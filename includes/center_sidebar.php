<!-- Mobile Header -->
<div class="mobile-header no-print">
    <div class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </div>
</div>

<!-- Overlay for Mobile Sidebar -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="sidebar no-print" id="mainSidebar">
    <div class="sidebar-header">
        <i class="fas fa-gem"></i>
        <span>CENTER PANEL</span>
    </div>
    <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php?v=1.1" class="<?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Dashboard</a></li>
        
        <li class="menu-label">Form Filling Dept</li>
        <li><a href="form_filling_volunteers.php?v=1.1" class="<?php echo $currentPage == 'form_filling_volunteers.php' ? 'active' : ''; ?>"><i class="fas fa-user-edit"></i> Balika Sanchalak</a></li>
        <li><a href="form_filling_reports.php?v=1.1" class="<?php echo $currentPage == 'form_filling_reports.php' ? 'active' : ''; ?>"><i class="fas fa-file-alt"></i> Submitted Form</a></li>
        <li><a href="student_list.php?v=1.1" class="<?php echo $currentPage == 'student_list.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Student List</a></li>
        <li><a href="global_attendance.php?v=1.1" class="<?php echo $currentPage == 'global_attendance.php' ? 'active' : ''; ?>"><i class="fas fa-globe"></i> Global Attendance</a></li>

        <li class="menu-label">Distributed Dept</li>
        <li><a href="distributed_volunteers.php?v=1.1" class="<?php echo $currentPage == 'distributed_volunteers.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Dist. Volunteers</a></li>
        <li><a href="distributed_reports.php?v=1.1" class="<?php echo $currentPage == 'distributed_reports.php' ? 'active' : ''; ?>"><i class="fas fa-chart-pie"></i> Dist. Reports</a></li>

        <li class="menu-label">History & Archives</li>
        <li><a href="campaign_history.php?v=1.1" class="<?php echo $currentPage == 'campaign_history.php' ? 'active' : ''; ?>"><i class="fas fa-archive"></i> Campaign History</a></li>
        <li><a href="clean_standards.php?v=1.1" class="<?php echo $currentPage == 'clean_standards.php' ? 'active' : ''; ?>"><i class="fas fa-broom"></i> Data Cleanup</a></li>

        <li class="sidebar-logout">
            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
    <div style="text-align: center; font-size: 0.75rem; color: rgba(255,255,255,0.3); margin-top: 1.5rem; letter-spacing: 0.5px; padding-bottom: 10px;">
        &copy; <?php echo date('Y'); ?> SMVS InamVitran.<br>All rights reserved.
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('mainSidebar').classList.toggle('active');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}
</script>
