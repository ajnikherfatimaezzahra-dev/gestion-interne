<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

require_role(['Admin']);

// Récupérer l'ID de l'utilisateur à supprimer
$id = $_GET['id'] ?? '';
if (empty($id)) {
    header('Location: index.php');
    exit;
}

// Empêcher de se supprimer soi-même
if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = 'Vous ne pouvez pas supprimer votre propre compte!';
    header('Location: index.php');
    exit;
}

try {
    // Récupérer l'utilisateur
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error'] = 'Utilisateur non trouvé';
        header('Location: index.php');
        exit;
    }

    // Supprimer l'utilisateur
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);

    $_SESSION['success'] = 'Utilisateur supprimé avec succès!';
    header('Location: index.php');
    exit;

} catch (PDOException $e) {
    $_SESSION['error'] = 'Erreur lors de la suppression: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>
