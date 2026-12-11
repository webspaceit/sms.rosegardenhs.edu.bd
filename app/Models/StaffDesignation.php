<?php
declare(strict_types=1);

namespace App\Models;

/** Designation catalogue for non-teaching employees. */
final class StaffDesignation
{
    public static function module(): array
    {
        return [
            'table' => 'staff_designations',
            'route' => '/staff-designations',
            'title' => 'Staff Designations',
            'singular' => 'staff designation',
            'createLabel' => 'New designation',
            'permission' => 'staff-designations.manage',
            'managePermission' => 'staff-designations.manage',
            'columns' => [
                ['name' => 'name', 'label' => 'Designation'],
                ['name' => 'description', 'label' => 'Description', 'format' => 'muted'],
                ['name' => 'is_active', 'label' => 'Status', 'format' => 'bool', 'on' => 'Active', 'off' => 'Inactive'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Designation name', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'uniqueScope' => 'branch', 'uniqueMessage' => 'This designation already exists.'],
                ['name' => 'description', 'label' => 'Description', 'type' => 'text', 'max' => 255],
                ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'checkboxLabel' => 'Available for new staff records', 'default' => 1],
            ],
            'search' => ['name', 'description'],
            'order' => 'name ASC',
        ];
    }
}
