<?php
require_once __DIR__ . '/auth.php';

// Get the root path by counting directory levels
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$depth = substr_count($scriptName, '/') - 1; // levels deep from root
$rootPath = str_repeat('../', max(0, $depth - 1));

$dashboardUrl = $rootPath . 'admin/dashboard.php';
$usersIndexUrl = $rootPath . 'admin/users/index.php';
$usersCreateUrl = $rootPath . 'admin/users/create.php';
$rhDashboardUrl = $rootPath . 'rh/dashboard.php';
$rhEmployeesUrl = $rootPath . 'rh/employees.php';
$rhCongesUrl = $rootPath . 'rh/conges.php';
$rhSalairesUrl = $rootPath . 'rh/salaires.php';
$rhRecrutementUrl = $rootPath . 'rh/recrutement.php';
$financeDashboardUrl = $rootPath . 'finance/dashboard.php';
$logoutUrl = $rootPath . 'auth/logout.php';
$active = $active ?? '';

$role = strtolower(current_role());

$adminItems = [
    ['url' => $dashboardUrl, 'label' => 'Dashboard', 'icon' => 'fas fa-chart-line', 'active' => 'dashboard'],
    ['url' => $usersIndexUrl, 'label' => 'Gestion des utilisateurs', 'icon' => 'fas fa-users', 'active' => 'users'],
    ['url' => $usersCreateUrl, 'label' => 'Ajouter un utilisateur', 'icon' => 'fas fa-user-plus', 'active' => 'create'],
];

$rhItems = [
    ['url' => $rhDashboardUrl, 'label' => 'RH Dashboard', 'icon' => 'fas fa-users', 'active' => 'rh_dashboard'],
    ['url' => $rhEmployeesUrl, 'label' => 'Employés', 'icon' => 'fas fa-id-card', 'active' => 'rh_employees'],
    ['url' => $rhCongesUrl, 'label' => 'Absences & Congés', 'icon' => 'fas fa-calendar', 'active' => 'rh_conges'],
    ['url' => $rhSalairesUrl, 'label' => 'Salaires', 'icon' => 'fas fa-money-bill', 'active' => 'rh_salaires'],
    ['url' => $rhRecrutementUrl, 'label' => 'Recrutement', 'icon' => 'fas fa-briefcase', 'active' => 'rh_recrutement'],
];

$financeItems = [
    ['url' => $financeDashboardUrl, 'label' => 'Finance Dashboard', 'icon' => 'fas fa-wallet', 'active' => 'finance_dashboard'],
    ['url' => $rootPath . 'finance/tableaux.php', 'label' => 'Tableaux Financiers', 'icon' => 'fas fa-table', 'active' => 'finance_tableaux'],
    ['url' => $rootPath . 'finance/designations.php', 'label' => 'Gestion des Désignations', 'icon' => 'fas fa-tag', 'active' => 'finance_designations'],
    ['url' => $rootPath . 'finance/ompic.php', 'label' => 'Statistiques OMPIC', 'icon' => 'fas fa-chart-bar', 'active' => 'finance_ompic'],
    ['url' => $rootPath . 'finance/kpi.php', 'label' => 'KPIs', 'icon' => 'fas fa-target', 'active' => 'finance_kpi'],
];

$menuItems = $adminItems;
if (strpos($role, 'rh') !== false) {
    $menuItems = $rhItems;
} elseif (strpos($role, 'finance') !== false) {
    $menuItems = $financeItems;
}
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    .sidebar {
        width: 250px;
        background: linear-gradient(135deg, #1a6b3f 0%, #0d4620 100%);
        color: white;
        padding: 20px;
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        overflow-y: auto;
        z-index: 1000;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        transition: width 0.3s ease;
    }

    .sidebar.collapsed {
        width: 90px;
        padding: 15px;
    }

    .sidebar h2 {
        font-size: 1.05em;
        margin-bottom: 25px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(255,255,255,0.18);
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        transition: all 0.3s ease;
    }

    .sidebar.collapsed h2 {
        display: none;
    }

    .toggle-btn {
        background: rgba(255,255,255,0.15);
        color: white;
        border: none;
        padding: 10px 12px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1.2em;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        transition: all 0.2s ease;
        margin-bottom: 20px;
    }

    .toggle-btn:hover {
        background: rgba(255,255,255,0.25);
    }

    .sidebar ul {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .sidebar li {
        margin: 0;
    }

    .sidebar a {
        color: rgba(255,255,255,0.88);
        text-decoration: none;
        display: flex;
        align-items: center;
        padding: 10px 12px;
        border-radius: 8px;
        transition: all 0.2s ease;
        font-size: 0.95em;
        white-space: nowrap;
    }

    .sidebar a:hover {
        background: rgba(255,255,255,0.12);
        color: #fff;
        transform: translateX(4px);
    }

    .sidebar.collapsed a:hover {
        transform: none;
    }

    .sidebar a.active {
        background: rgba(0, 168, 84, 0.92);
        color: #fff;
        box-shadow: 0 6px 14px rgba(0, 168, 84, 0.25);
    }

    .emoji {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        background: rgba(255,255,255,0.12);
        border-radius: 6px;
        margin-right: 10px;
        font-size: 1.05em;
        flex-shrink: 0;
        transition: all 0.3s ease;
        color: white;
    }
    
    .sidebar a i {
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,0.12);
        border-radius: 6px;
        margin-right: 10px;
        font-size: 1.1em;
        color: white;
        flex-shrink: 0;
        transition: all 0.3s ease;
    }
    
    .sidebar a:hover i {
        background: rgba(255,255,255,0.2);
        transform: translateX(2px);
    }
    
    .sidebar a.active i {
        background: rgba(255,255,255,0.3);
        color: #ffffff;
    }

    .sidebar.collapsed .emoji {
        margin-right: 0;
    }

    .sidebar.collapsed a i {
        margin-right: 0;
    }

    .sidebar-label {
        transition: all 0.3s ease;
        overflow: hidden;
    }

    .sidebar.collapsed .sidebar-label {
        display: none;
    }

    @media (max-width: 768px) {
        .sidebar {
            position: relative;
            width: 100%;
            height: auto;
        }

        .sidebar.collapsed {
            width: 100%;
        }

        .sidebar ul {
            flex-direction: column;
        }

        .toggle-btn {
            display: none;
        }
    }
</style>

<div class="sidebar" id="sidebar">
    <button class="toggle-btn" id="toggleBtn" title="Replier/Déreplier">
        <i class="fas fa-bars"></i>
    </button>
    <h2>Menu</h2>
    <ul>
        <?php foreach ($menuItems as $item): ?>
            <li>
                <a href="<?= htmlspecialchars($item['url']) ?>" class="<?= $active === $item['active'] ? 'active' : '' ?>" title="<?= htmlspecialchars($item['label']) ?>">
                    <i class="<?= htmlspecialchars($item['icon']) ?>"></i><span class="sidebar-label"><?= htmlspecialchars($item['label']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
        <li style="margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);"><a href="<?= htmlspecialchars($logoutUrl) ?>" title="Déconnexion">
            <i class="fas fa-door-open"></i><span class="sidebar-label">Déconnexion</span>
        </a></li>
    </ul>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggleBtn');
        const sidebarState = localStorage.getItem('sidebarCollapsed');
        
        // Restaurer l'état de la sidebar
        if (sidebarState === 'true') {
            sidebar.classList.add('collapsed');
        }
        
        // Toggle sidebar
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
    });
</script>
