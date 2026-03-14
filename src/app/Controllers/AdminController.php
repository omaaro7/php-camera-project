<?php

namespace App\Controllers;

class AdminController
{
    public function showDashboard()
    {
        // Logic to display the admin dashboard
        include_once '../Views/admin.php';
    }

    public function manageVideoFeeds()
    {
        // Logic to manage video feeds
    }
}