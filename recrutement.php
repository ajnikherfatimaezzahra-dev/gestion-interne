<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['RH Manager', 'RH']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'rh_recrutement';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';
$cv_folder = __DIR__ . '/../assets/cv/';

// Create CV folder if it doesn't exist
if (!is_dir($cv_folder)) {
    mkdir($cv_folder, 0755, true);
}

// Handle file downloads
if (isset($_GET['download_cv']) && !empty($_GET['candidate_id'])) {
    try {
        $stmt = $pdo->prepare('SELECT cv_file FROM candidates WHERE id = :id');
        $stmt->execute([':id' => $_GET['candidate_id']]);
        $candidate = $stmt->fetch();
        
        if ($candidate && $candidate['cv_file']) {
            $file_path = $cv_folder . $candidate['cv_file'];
            if (file_exists($file_path)) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($candidate['cv_file']) . '"');
                header('Content-Length: ' . filesize($file_path));
                readfile($file_path);
                exit;
            }
        }
    } catch (Exception $e) {
        // ignore
    }
}

// Handle CV deletion
if (isset($_POST['delete_cv']) && !empty($_POST['candidate_id'])) {
    try {
        $stmt = $pdo->prepare('SELECT cv_file FROM candidates WHERE id = :id');
        $stmt->execute([':id' => $_POST['candidate_id']]);
        $candidate = $stmt->fetch();
        
        if ($candidate && $candidate['cv_file']) {
            $file_path = $cv_folder . $candidate['cv_file'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $stmt = $pdo->prepare('UPDATE candidates SET cv_file = NULL WHERE id = :id');
            $stmt->execute([':id' => $_POST['candidate_id']]);
            $message = 'CV supprimé.';
        }
    } catch (Exception $e) {
        $message = 'Erreur: ' . $e->getMessage();
    }
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add_offer') {
        $stmt = $pdo->prepare("INSERT INTO job_offers (title, description, department, location, salary_min, salary_max, employment_type, experience_required, education_level, is_active, posted_date, deadline, created_by) VALUES (:title, :description, :department, :location, :salary_min, :salary_max, :employment_type, :experience_required, :education_level, :is_active, :posted_date, :deadline, :created_by)");
        try {
            $stmt->execute([
                ':title' => $_POST['title'],
                ':description' => $_POST['description'],
                ':department' => $_POST['department'],
                ':location' => $_POST['location'],
                ':salary_min' => $_POST['salary_min'] ?: null,
                ':salary_max' => $_POST['salary_max'] ?: null,
                ':employment_type' => $_POST['employment_type'],
                ':experience_required' => $_POST['experience_required'] ?: null,
                ':education_level' => $_POST['education_level'] ?: null,
                ':is_active' => 1,
                ':posted_date' => date('Y-m-d'),
                ':deadline' => $_POST['deadline'] ?: null,
                ':created_by' => $_SESSION['user_id'] ?? 1
            ]);
            $message = '✓ Offre d\'emploi créée.';
        } catch (Exception $e) {
            $message = '✗ Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'add_candidate') {
        $cv_file = null;
        
        // Handle CV upload
        if (!empty($_FILES['cv_file']['name'])) {
            $upload_file = $_FILES['cv_file'];
            $ext = pathinfo($upload_file['name'], PATHINFO_EXTENSION);
            $allowed = ['pdf', 'doc', 'docx'];
            
            if (in_array(strtolower($ext), $allowed) && $upload_file['size'] <= 5242880) { // 5MB max
                $new_filename = 'cv_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($upload_file['tmp_name'], $cv_folder . $new_filename)) {
                    $cv_file = $new_filename;
                }
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO candidates (job_offer_id, first_name, last_name, email, phone, address, city, cv_file, education, experience, skills, status, application_date) VALUES (:job_offer_id, :first_name, :last_name, :email, :phone, :address, :city, :cv_file, :education, :experience, :skills, :status, :application_date)");
        try {
            $stmt->execute([
                ':job_offer_id' => $_POST['job_offer_id'],
                ':first_name' => $_POST['first_name'],
                ':last_name' => $_POST['last_name'],
                ':email' => $_POST['email'],
                ':phone' => $_POST['phone'] ?: null,
                ':address' => $_POST['address'] ?: null,
                ':city' => $_POST['city'] ?: null,
                ':cv_file' => $cv_file,
                ':education' => $_POST['education'] ?: null,
                ':experience' => $_POST['experience'] ?: null,
                ':skills' => $_POST['skills'] ?: null,
                ':status' => 'En attente',
                ':application_date' => date('Y-m-d H:i:s')
            ]);
            $message = '✓ Candidat ajouté.';
        } catch (Exception $e) {
            $message = '✗ Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'update_candidate_status' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE candidates SET status = :status WHERE id = :id");
        try {
            $stmt->execute([':status' => $_POST['status'], ':id' => $_POST['id']]);
            $message = '✓ Statut mis à jour.';
        } catch (Exception $e) {
            $message = '✗ Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete_candidate' && !empty($_POST['id'])) {
        try {
            $stmt = $pdo->prepare('SELECT cv_file FROM candidates WHERE id = :id');
            $stmt->execute([':id' => $_POST['id']]);
            $candidate = $stmt->fetch();
            
            if ($candidate && $candidate['cv_file']) {
                $file_path = $cv_folder . $candidate['cv_file'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }
            
            $stmt = $pdo->prepare("DELETE FROM candidates WHERE id = :id");
            $stmt->execute([':id' => $_POST['id']]);
            $message = '✓ Candidat supprimé.';
        } catch (Exception $e) {
            $message = '✗ Erreur: ' . $e->getMessage();
        }
    }
    
    header('Location: recrutement.php');
    exit;
}

// Fetch designations
$designations = [];
try {
    $dstmt = $pdo->query('SELECT id, title FROM designations ORDER BY title');
    $designations = $dstmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Fetch offers
$offers = [];
try {
    $ostmt = $pdo->query('SELECT id, title, department FROM job_offers WHERE is_active = 1 ORDER BY posted_date DESC');
    $offers = $ostmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Fetch all job offers with stats
$all_offers = [];
try {
    $astmt = $pdo->query('SELECT jo.*, COUNT(c.id) as candidate_count FROM job_offers jo LEFT JOIN candidates c ON jo.id = c.job_offer_id GROUP BY jo.id ORDER BY jo.posted_date DESC');
    $all_offers = $astmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Fetch candidates
$candidates = [];
try {
    $cstmt = $pdo->query('SELECT c.*, jo.title as offer_title FROM candidates c JOIN job_offers jo ON c.job_offer_id = jo.id ORDER BY c.application_date DESC');
    $candidates = $cstmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Candidate statistics
$stats = ['total' => 0, 'en_attente' => 0, 'preselectionne' => 0, 'entretien' => 0, 'offre' => 0, 'rejet' => 0, 'embauche' => 0];
foreach ($candidates as $c) {
    $stats['total']++;
    switch ($c['status']) {
        case 'En attente': $stats['en_attente']++; break;
        case 'Présélectionné': $stats['preselectionne']++; break;
        case 'Entretien': $stats['entretien']++; break;
        case 'Offre faite': $stats['offre']++; break;
        case 'Rejeté': $stats['rejet']++; break;
        case 'Embauché': $stats['embauche']++; break;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>RH - Recrutement</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
        .container { margin-left: 270px; padding: 20px; }
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .header-section h1 { color: #1a6b3f; font-size: 2em; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 15px; border-radius: 8px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.05); border-left: 4px solid #1a6b3f; }
        .stat-number { font-size: 1.8em; font-weight: bold; color: #1a6b3f; }
        .stat-label { font-size: 0.85em; color: #666; margin-top: 5px; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .card h2 { color: #1a6b3f; margin-bottom: 15px; font-size: 1.4em; border-bottom: 2px solid #1a6b3f; padding-bottom: 10px; }
        .alert { padding: 12px; border-radius: 4px; margin-bottom: 15px; }
        .alert.success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert.error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #f8f9fa; color: #1a6b3f; padding: 12px; text-align: left; font-weight: 600; border-bottom: 2px solid #dee2e6; }
        td { padding: 12px; border-bottom: 1px solid #dee2e6; }
        tr:hover { background: #f8f9fa; }
        form { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
        input, select, textarea { padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: inherit; font-size: 0.95em; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #1a6b3f; box-shadow: 0 0 0 2px rgba(26, 107, 63, 0.1); }
        textarea { resize: vertical; }
        button { padding: 10px 16px; background: #1a6b3f; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; transition: all 0.2s; }
        button:hover { background: #0d4620; transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        button.secondary { background: #6c757d; }
        button.secondary:hover { background: #5a6268; }
        button.danger { background: #dc3545; }
        button.danger:hover { background: #c82333; }
        .badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 0.85em; font-weight: 500; }
        .badge.en-attente { background: #ffc107; color: #333; }
        .badge.preselectionne { background: #17a2b8; color: white; }
        .badge.entretien { background: #007bff; color: white; }
        .badge.offre { background: #28a745; color: white; }
        .badge.rejet { background: #dc3545; color: white; }
        .badge.embauche { background: #20c997; color: white; }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
        .action-buttons button { padding: 6px 12px; font-size: 0.9em; }
        .form-group { display: flex; gap: 10px; flex-wrap: wrap; }
        .form-group.full { flex-basis: 100%; }
        .form-group input, .form-group select, .form-group textarea { flex: 1; min-width: 150px; }
        .cv-info { display: flex; align-items: center; gap: 10px; }
        .cv-filename { background: #f8f9fa; padding: 5px 10px; border-radius: 4px; font-family: monospace; font-size: 0.85em; }
        @media (max-width: 768px) {
            .container { margin-left: 0; padding: 15px; }
            .header-section { flex-direction: column; align-items: flex-start; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header-section">
        <h1>Gestion du Recrutement</h1>
    </div>
    
    <?php if ($message): ?>
        <div class="alert <?= strpos($message, '✓') === 0 ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $stats['total'] ?></div>
            <div class="stat-label">Candidats total</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['en_attente'] ?></div>
            <div class="stat-label">En attente</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['preselectionne'] ?></div>
            <div class="stat-label">Présélectionnés</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['entretien'] ?></div>
            <div class="stat-label">En entretien</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['embauche'] ?></div>
            <div class="stat-label">Embauchés</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $stats['rejet'] ?></div>
            <div class="stat-label">Rejetés</div>
        </div>
    </div>

    <!-- Create Job Offer -->
    <div class="card">
        <h2>📋 Créer une offre d'emploi</h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_offer">
            <div class="form-group">
                <input type="text" name="title" placeholder="Titre du poste *" required style="flex: 2;">
                <input type="text" name="department" placeholder="Département" style="flex: 1;">
                <input type="text" name="location" placeholder="Localisation" style="flex: 1;">
            </div>
            <div class="form-group full">
                <textarea name="description" placeholder="Description du poste *" required style="height: 100px;"></textarea>
            </div>
            <div class="form-group">
                <input type="number" name="salary_min" placeholder="Salaire min" step="0.01" style="flex: 1;">
                <input type="number" name="salary_max" placeholder="Salaire max" step="0.01" style="flex: 1;">
                <select name="employment_type" style="flex: 1;">
                    <option value="CDI">CDI</option>
                    <option value="CDD">CDD</option>
                    <option value="Stage">Stage</option>
                    <option value="Freelance">Freelance</option>
                </select>
                <input type="number" name="experience_required" placeholder="Expérience (ans)" style="flex: 1;">
                <input type="date" name="deadline" placeholder="Date limite" style="flex: 1;">
            </div>
            <button type="submit" style="align-self: flex-start;">Créer offre</button>
        </form>
    </div>

    <!-- Job Offers List -->
    <div class="card">
        <h2>📌 Offres d'emploi actives</h2>
        <table>
            <thead>
                <tr><th>Poste</th><th>Département</th><th>Type</th><th>Candidats</th><th>Date de création</th><th>Date limite</th></tr>
            </thead>
            <tbody>
            <?php foreach ($all_offers as $o): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($o['title']) ?></strong></td>
                    <td><?= htmlspecialchars($o['department'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($o['employment_type'] ?? '-') ?></td>
                    <td><span class="badge" style="background: #1a6b3f; color: white;"><?= $o['candidate_count'] ?></span></td>
                    <td><?= date('d/m/Y', strtotime($o['posted_date'])) ?></td>
                    <td><?= $o['deadline'] ? date('d/m/Y', strtotime($o['deadline'])) : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Candidate -->
    <div class="card">
        <h2>👥 Ajouter un candidat</h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_candidate">
            <div class="form-group">
                <select name="job_offer_id" required style="flex: 1;">
                    <option value="">-- Sélectionner une offre --</option>
                    <?php foreach ($offers as $o): ?>
                        <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="first_name" placeholder="Prénom *" required style="flex: 1;">
                <input type="text" name="last_name" placeholder="Nom *" required style="flex: 1;">
                <input type="email" name="email" placeholder="Email *" required style="flex: 1;">
            </div>
            <div class="form-group">
                <input type="tel" name="phone" placeholder="Téléphone" style="flex: 1;">
                <input type="text" name="address" placeholder="Adresse" style="flex: 1;">
                <input type="text" name="city" placeholder="Ville" style="flex: 1;">
            </div>
            <div class="form-group">
                <input type="text" name="education" placeholder="Formation/Diplôme" style="flex: 1;">
                <input type="number" name="experience" placeholder="Années d'expérience" style="flex: 1;">
                <input type="text" name="skills" placeholder="Compétences principales" style="flex: 1;">
            </div>
            <div class="form-group full">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <span>📄 Télécharger un CV (PDF, DOC, DOCX - max 5MB):</span>
                    <input type="file" name="cv_file" accept=".pdf,.doc,.docx" style="flex: 1; padding: 5px;">
                </label>
            </div>
            <button type="submit" style="align-self: flex-start;">Ajouter candidat</button>
        </form>
    </div>

    <!-- Candidates List -->
    <div class="card">
        <h2>📋 Tous les candidats</h2>
        <table>
            <thead>
                <tr><th>Nom</th><th>Email</th><th>Offre</th><th>Candidature</th><th>Statut</th><th>CV</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($candidates as $c): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></strong></td>
                    <td><a href="mailto:<?= $c['email'] ?>" style="color: #1a6b3f; text-decoration: none;"><?= htmlspecialchars($c['email']) ?></a></td>
                    <td><?= htmlspecialchars($c['offer_title']) ?></td>
                    <td><?= date('d/m/Y', strtotime($c['application_date'])) ?></td>
                    <td>
                        <form method="post" style="display:inline; margin: 0;">
                            <input type="hidden" name="action" value="update_candidate_status">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <select name="status" onchange="this.form.submit()" style="padding: 6px; border-radius: 4px; border: 1px solid #ddd;">
                                <option value="En attente" <?= $c['status'] === 'En attente' ? 'selected' : '' ?>>En attente</option>
                                <option value="Présélectionné" <?= $c['status'] === 'Présélectionné' ? 'selected' : '' ?>>Présélectionné</option>
                                <option value="Entretien" <?= $c['status'] === 'Entretien' ? 'selected' : '' ?>>Entretien</option>
                                <option value="Offre faite" <?= $c['status'] === 'Offre faite' ? 'selected' : '' ?>>Offre faite</option>
                                <option value="Rejeté" <?= $c['status'] === 'Rejeté' ? 'selected' : '' ?>>Rejeté</option>
                                <option value="Embauché" <?= $c['status'] === 'Embauché' ? 'selected' : '' ?>>Embauché</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        <?php if ($c['cv_file']): ?>
                            <div class="cv-info">
                                <a href="recrutement.php?download_cv=1&candidate_id=<?= $c['id'] ?>" title="Télécharger le CV">
                                    <button type="button" style="padding: 5px 10px; font-size: 0.85em;">📥 Télécharger</button>
                                </a>
                            </div>
                        <?php else: ?>
                            <span style="color: #999;">Pas de CV</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <?php if ($c['cv_file']): ?>
                                <form method="post" style="display:inline; margin: 0;">
                                    <input type="hidden" name="delete_cv" value="1">
                                    <input type="hidden" name="candidate_id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="secondary" style="padding: 5px 10px; font-size: 0.85em;" onclick="return confirm('Supprimer ce CV ?')">❌ CV</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" style="display:inline; margin: 0;">
                                <input type="hidden" name="action" value="delete_candidate">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" class="danger" style="padding: 5px 10px; font-size: 0.85em;" onclick="return confirm('Supprimer ce candidat ?')">🗑️ Candidat</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (empty($candidates)): ?>
            <p style="text-align: center; color: #999; padding: 30px;">Aucun candidat pour le moment.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
