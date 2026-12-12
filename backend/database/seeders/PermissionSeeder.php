<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['code' => 'users.view', 'name' => 'View Users', 'module' => 'users', 'description' => 'View list and details of users'],
            ['code' => 'users.create', 'name' => 'Create Users', 'module' => 'users', 'description' => 'Create new users'],
            ['code' => 'users.update', 'name' => 'Update Users', 'module' => 'users', 'description' => 'Edit existing users'],
            ['code' => 'users.delete', 'name' => 'Delete Users', 'module' => 'users', 'description' => 'Delete users'],

            ['code' => 'roles.manage', 'name' => 'Manage Roles', 'module' => 'roles', 'description' => 'Create, update, and delete roles'],

            ['code' => 'branches.view', 'name' => 'View Branches', 'module' => 'branches', 'description' => 'View list and details of branches'],
            ['code' => 'branches.manage', 'name' => 'Manage Branches', 'module' => 'branches', 'description' => 'Create, update, and delete branches'],

            ['code' => 'companies.view', 'name' => 'View Company', 'module' => 'companies', 'description' => 'View company information and settings'],
            ['code' => 'companies.edit', 'name' => 'Edit Company', 'module' => 'companies', 'description' => 'Edit company information and settings'],

            ['code' => 'patients.view', 'name' => 'View Patients', 'module' => 'patients', 'description' => 'View list and details of patients'],
            ['code' => 'patients.create', 'name' => 'Create Patients', 'module' => 'patients', 'description' => 'Register new patients'],
            ['code' => 'patients.update', 'name' => 'Update Patients', 'module' => 'patients', 'description' => 'Edit patient information'],
            ['code' => 'patients.delete', 'name' => 'Delete Patients', 'module' => 'patients', 'description' => 'Delete patient records'],

            ['code' => 'appointments.view', 'name' => 'View Appointments', 'module' => 'appointments', 'description' => 'View appointments and schedules'],
            ['code' => 'appointments.create', 'name' => 'Create Appointments', 'module' => 'appointments', 'description' => 'Create new appointments'],
            ['code' => 'appointments.update', 'name' => 'Update Appointments', 'module' => 'appointments', 'description' => 'Reschedule or modify appointments'],
            ['code' => 'appointments.delete', 'name' => 'Delete Appointments', 'module' => 'appointments', 'description' => 'Delete appointments'],
            ['code' => 'appointments.cancel', 'name' => 'Cancel Appointments', 'module' => 'appointments', 'description' => 'Cancel appointments'],
            ['code' => 'appointments.check_in', 'name' => 'Check In Appointments', 'module' => 'appointments', 'description' => 'Check in patients for appointments'],
            ['code' => 'appointments.complete', 'name' => 'Complete Appointments', 'module' => 'appointments', 'description' => 'Mark appointments as completed'],

            ['code' => 'doctors.view', 'name' => 'View Doctors', 'module' => 'doctors', 'description' => 'View list and details of doctors'],
            ['code' => 'doctors.create', 'name' => 'Create Doctors', 'module' => 'doctors', 'description' => 'Add new doctors'],
            ['code' => 'doctors.update', 'name' => 'Update Doctors', 'module' => 'doctors', 'description' => 'Edit doctor information'],
            ['code' => 'doctors.delete', 'name' => 'Delete Doctors', 'module' => 'doctors', 'description' => 'Remove doctor records'],

            ['code' => 'billing.view', 'name' => 'View Billing', 'module' => 'billing', 'description' => 'View invoices, payments and billing information'],
            ['code' => 'billing.create', 'name' => 'Create Invoices', 'module' => 'billing', 'description' => 'Create invoices'],
            ['code' => 'billing.update', 'name' => 'Update Billing', 'module' => 'billing', 'description' => 'Issue and update invoices'],
            ['code' => 'billing.cancel', 'name' => 'Cancel Invoices', 'module' => 'billing', 'description' => 'Cancel invoices'],

            ['code' => 'payments.create', 'name' => 'Record Payments', 'module' => 'billing', 'description' => 'Record payments against invoices'],
            ['code' => 'payments.refund', 'name' => 'Refund Payments', 'module' => 'billing', 'description' => 'Refund completed payments'],

            ['code' => 'insurance.view', 'name' => 'View Insurance Claims', 'module' => 'billing', 'description' => 'View insurance claims'],
            ['code' => 'insurance.manage', 'name' => 'Manage Insurance Claims', 'module' => 'billing', 'description' => 'Create, submit and process insurance claims'],

            ['code' => 'accounting.view', 'name' => 'View Accounting', 'module' => 'accounting', 'description' => 'View accounts, journal entries and periods'],
            ['code' => 'accounting.manage', 'name' => 'Manage Accounting', 'module' => 'accounting', 'description' => 'Create accounts and journal entries'],
            ['code' => 'accounting.post', 'name' => 'Post Journal Entries', 'module' => 'accounting', 'description' => 'Post draft journal entries'],
            ['code' => 'accounting.reverse', 'name' => 'Reverse Journal Entries', 'module' => 'accounting', 'description' => 'Reverse posted journal entries'],
            ['code' => 'accounting.period.close', 'name' => 'Close Accounting Periods', 'module' => 'accounting', 'description' => 'Close and lock accounting periods'],

            ['code' => 'laboratory.view', 'name' => 'View Laboratory', 'module' => 'laboratory', 'description' => 'View lab orders, results and test catalog'],
            ['code' => 'laboratory.order', 'name' => 'Order Lab Tests', 'module' => 'laboratory', 'description' => 'Create and cancel lab orders'],
            ['code' => 'laboratory.collect', 'name' => 'Collect Specimens', 'module' => 'laboratory', 'description' => 'Mark specimens as collected'],
            ['code' => 'laboratory.result', 'name' => 'Enter Lab Results', 'module' => 'laboratory', 'description' => 'Enter lab results'],
            ['code' => 'laboratory.verify', 'name' => 'Verify Lab Results', 'module' => 'laboratory', 'description' => 'Verify lab results'],
            ['code' => 'laboratory.amend', 'name' => 'Amend Lab Results', 'module' => 'laboratory', 'description' => 'Amend verified lab results'],

            ['code' => 'pharmacy.view', 'name' => 'View Pharmacy', 'module' => 'pharmacy', 'description' => 'View medications, stock, prescriptions and dispensing'],
            ['code' => 'pharmacy.medications.manage', 'name' => 'Manage Medications', 'module' => 'pharmacy', 'description' => 'Create and update medication records'],
            ['code' => 'pharmacy.inventory.manage', 'name' => 'Manage Inventory', 'module' => 'pharmacy', 'description' => 'Receive, adjust and transfer stock'],
            ['code' => 'pharmacy.prescriptions.create', 'name' => 'Create Prescriptions', 'module' => 'pharmacy', 'description' => 'Create prescriptions'],
            ['code' => 'pharmacy.dispense', 'name' => 'Dispense Medications', 'module' => 'pharmacy', 'description' => 'Dispense prescribed medications'],
            ['code' => 'pharmacy.controlled.dispense', 'name' => 'Dispense Controlled Substances', 'module' => 'pharmacy', 'description' => 'Dispense controlled substances'],

            ['code' => 'audit.view', 'name' => 'View Audit Log', 'module' => 'audit', 'description' => 'View audit trails and activity logs'],

            ['code' => 'settings.view', 'name' => 'View Settings', 'module' => 'settings', 'description' => 'View system settings'],
            ['code' => 'settings.edit', 'name' => 'Edit Settings', 'module' => 'settings', 'description' => 'Modify system settings'],

            ['code' => 'admissions.view', 'name' => 'View Admissions', 'module' => 'admissions', 'description' => 'View inpatient admissions and bed assignments'],
            ['code' => 'admissions.create', 'name' => 'Create Admissions', 'module' => 'admissions', 'description' => 'Admit patients'],
            ['code' => 'admissions.transfer', 'name' => 'Transfer Patients', 'module' => 'admissions', 'description' => 'Transfer patients between beds and wards'],
            ['code' => 'admissions.discharge', 'name' => 'Discharge Patients', 'module' => 'admissions', 'description' => 'Discharge admitted patients'],

            ['code' => 'rooms.view', 'name' => 'View Wards and Rooms', 'module' => 'rooms', 'description' => 'View wards, rooms, and bed statuses'],
            ['code' => 'rooms.manage', 'name' => 'Manage Wards and Rooms', 'module' => 'rooms', 'description' => 'Create and modify wards, rooms, and beds'],
            ['code' => 'beds.assign', 'name' => 'Assign Beds', 'module' => 'rooms', 'description' => 'Assign available beds to admitted patients'],

            ['code' => 'nursing.vitals.view', 'name' => 'View Nursing Vitals', 'module' => 'nursing', 'description' => 'View recorded patient vitals'],
            ['code' => 'nursing.vitals.create', 'name' => 'Record Nursing Vitals', 'module' => 'nursing', 'description' => 'Record new patient vitals'],
            ['code' => 'nursing.notes.view', 'name' => 'View Nursing Notes', 'module' => 'nursing', 'description' => 'View nursing notes and shift handovers'],
            ['code' => 'nursing.notes.create', 'name' => 'Create Nursing Notes', 'module' => 'nursing', 'description' => 'Add new nursing notes'],
            ['code' => 'nursing.care-plans.view', 'name' => 'View Care Plans', 'module' => 'nursing', 'description' => 'View patient nursing care plans'],
            ['code' => 'nursing.care-plans.manage', 'name' => 'Manage Care Plans', 'module' => 'nursing', 'description' => 'Create and complete nursing care plans'],

            ['code' => 'maintenance.view', 'name' => 'View Maintenance Requests', 'module' => 'maintenance', 'description' => 'View room and bed maintenance logs'],
            ['code' => 'maintenance.manage', 'name' => 'Manage Maintenance', 'module' => 'maintenance', 'description' => 'Create, start, and complete maintenance requests'],

            ['code' => 'medication-catalog.view', 'name' => 'View Medication Catalog', 'module' => 'pharmacy', 'description' => 'View the global medication master catalog'],
            ['code' => 'medication-catalog.manage', 'name' => 'Manage Medication Catalog', 'module' => 'pharmacy', 'description' => 'Manage global medication catalog items and sectors'],
            ['code' => 'medication-imports.view', 'name' => 'View Medication Imports', 'module' => 'pharmacy', 'description' => 'View medication import jobs and progress'],
            ['code' => 'medication-imports.create', 'name' => 'Create Medication Imports', 'module' => 'pharmacy', 'description' => 'Upload files and create medication import jobs'],
            ['code' => 'medication-imports.execute', 'name' => 'Execute Medication Imports', 'module' => 'pharmacy', 'description' => 'Confirm and run medication imports'],
            ['code' => 'medication-imports.cancel', 'name' => 'Cancel Medication Imports', 'module' => 'pharmacy', 'description' => 'Cancel or pause running medication imports'],
            ['code' => 'medication-imports.download-errors', 'name' => 'Download Import Error Reports', 'module' => 'pharmacy', 'description' => 'Download sanitized import error reports'],
            ['code' => 'medication-sectors.manage', 'name' => 'Manage Medication Sectors', 'module' => 'pharmacy', 'description' => 'Assign catalog items to pharmacy, clinic and hospital sectors'],
            ['code' => 'company-medications.manage', 'name' => 'Manage Company Medications', 'module' => 'pharmacy', 'description' => 'Activate catalog items as company medications'],

            ['code' => 'telemedicine.view', 'name' => 'View Telemedicine', 'module' => 'telemedicine', 'description' => 'View the telemedicine waiting room and consultations'],
            ['code' => 'telemedicine.manage', 'name' => 'Manage Telemedicine', 'module' => 'telemedicine', 'description' => 'Start and end video consultations, send messages and call signals'],
        ];

        Permission::insertOrIgnore($permissions);
    }
}
