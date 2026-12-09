<?php

namespace Modules\Samples\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait BranchAuthorization
{
    protected array $moduleKeyAliases = [
        "planning_calendar"   => ["planning_calendar", "planning"],
        "tasks"               => ["tasks", "planning", "project_management"],
        "contacts"            => ["contacts", "customers"],
        "activities"          => ["activities", "customers"],
        "requests"            => ["requests", "customer_requests", "offers"],
        "customer_requests"   => ["customer_requests", "requests", "offers"],
        "offer_templates"     => ["offer_templates", "offers"],
        "samples"             => ["samples", "sample_management", "lims"],
        "sample_management"   => ["sample_management", "samples", "lims"],
        "barcode_tracker"     => ["barcode_tracker", "sample_management", "lims"],
        "barcode_tracking"    => ["barcode_tracking", "sample_management", "lims"],
        "sample_transfers"    => ["sample_transfers", "sample_management", "lims"],
        "sample_disposals"    => ["sample_disposals", "sample_management", "lims"],
        "storage_locations"   => ["storage_locations", "sample_management", "lims"],
        "sample_preparations" => ["sample_preparations", "test_management", "lims"],
        "test_management"     => ["test_management", "analysis", "lims"],
        "reporting"           => ["reporting", "test_management", "lims"],
        "methods"             => ["methods", "analysis_methods", "test_management"],
        "parameters"          => ["parameters", "scope_parameters", "analysis_parameters", "scope_types"],
        "scope_parameters"    => ["scope_parameters", "parameters"],
        "analysis_parameters" => ["analysis_parameters", "parameters"],
        "scope_types"         => ["scope_types", "parameters"],
        "inventory"           => ["inventory", "materials", "devices"],
        "inventory_count"     => ["inventory_count", "materials"],
        "equipment"           => ["equipment", "devices"],
        "purchase_requests"   => ["purchase_requests", "purchase"],
        "purchase_offers"     => ["purchase_offers", "purchase"],
        "purchase_orders"     => ["purchase_orders", "purchase"],
        "supplier_classes"    => ["supplier_classes", "suppliers", "purchase"],
        "qms_plans"           => ["qms_plans", "qms_trainings", "qms"],
        "qms_requests"        => ["qms_requests", "qms_trainings", "qms"],
        "qms_my_trainings"    => ["qms_my_trainings", "qms_trainings", "qms"],
        "qms_emergency"       => ["qms_emergency", "qms_risks", "qms"],
        "emergency_plans"     => ["emergency_plans", "qms_risks", "qms_emergency", "qms"],
    ];

    protected function authorizeBranchAction(string $moduleKey, string $level = "view_level", ?Model $record = null): int
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $branchId = session("active_branch_id");
        if ($branchId === null || $branchId === "") {
            $branchId = 1;
            session([
                "active_branch_id"   => 1,
                "active_branch_name" => "Merkez Şube",
            ]);
        }

        if ($record && isset($record->branch_id) && $record->branch_id !== null) {
            abort_unless((int) $record->branch_id === (int) $branchId, 404);
        }

        if ((method_exists($user, "isAdmin") && $user->isAdmin()) || (method_exists($user, "hasRole") && $user->hasRole("admin") && !$user->active_role_id)) {
            return (int) $branchId;
        }

        if (!$user->active_role_id && $user->roles && $user->roles->count() > 0) {
            $user->active_role_id = $user->roles->first()->id;
            $user->saveQuietly();
        }

        $dbColumn = match ($level) {
            "create_level", "create", "can_create" => "can_create",
            "export_level", "export", "can_export" => "can_export",
            "update_level", "update", "edit"       => "update_level",
            "delete_level", "delete", "destroy"    => "delete_level",
            default                                => "view_level",
        };

        $keysToCheck = $this->moduleKeyAliases[$moduleKey] ?? [$moduleKey];

        $permissions = DB::table("role_permissions")
            ->join("modules", "role_permissions.module_id", "=", "modules.id")
            ->where("role_permissions.role_id", $user->active_role_id)
            ->whereIn("modules.module_key", $keysToCheck)
            ->select("role_permissions.*")
            ->get();

        $hasPerm = $permissions->contains(fn($p) => (int) ($p->{$dbColumn} ?? 0) > 0);
        $hasView = $permissions->contains(fn($p) => (int) ($p->view_level ?? 0) > 0);

        if (!$hasPerm && !$hasView) {
            abort(403, "Bu işlem için yetkiniz bulunmamaktadır.");
        }

        return (int) $branchId;
    }
}