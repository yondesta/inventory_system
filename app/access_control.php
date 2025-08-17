<?php
/**
 * Centralized Role-Based Access Control (RBAC)
 * This file contains functions to check a user's role and their permissions
 * for specific actions across the application.
 */

require_once "config.php"; // Assuming this is where your database connection is

/**
 * Checks if the current user has the required role.
 * @param string|array $required_roles The role(s) required to access an action.
 * @param PDO $pdo The PDO database connection object.
 * @return bool True if the user has the required role, false otherwise.
 */
function hasAccess($required_roles, $pdo) {
    // Check if the user is logged in
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $user_id = $_SESSION['user_id'];
    $user_role = '';

    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user_data) {
            $user_role = $user_data['role'];
        }
    } catch (PDOException $e) {
        // Log the error for debugging purposes
        error_log("Database error fetching user role: " . $e->getMessage());
        return false;
    }

    // Convert required roles to an array if it's a single string
    if (!is_array($required_roles)) {
        $required_roles = [$required_roles];
    }
    
    // Check if the user's role is in the list of allowed roles
    return in_array($user_role, $required_roles);
}

/**
 * Enforces access by redirecting or stopping the script if the user lacks permission.
 * @param string|array $required_roles The role(s) required to access an action.
 * @param PDO $pdo The PDO database connection object.
 */
function enforceAccess($required_roles, $pdo) {
    if (!hasAccess($required_roles, $pdo)) {
        // Display a simple access denied message and stop script execution
        die("<h3>Access Denied!</h3><p>You do not have permission to perform this action.</p>");
    }
}
