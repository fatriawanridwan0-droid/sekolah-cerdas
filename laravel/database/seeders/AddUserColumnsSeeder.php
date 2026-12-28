<?php

namespace Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AddUserColumnsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Add username to users table if not exists, then populate and make unique
        // Column may already exist from earlier migration, so just try to add and ignore if exists
        try {
            DB::statement("ALTER TABLE users ADD COLUMN username VARCHAR(255) NULL DEFAULT NULL");
            DB::statement("UPDATE users SET username = identifier");
            DB::statement("CREATE UNIQUE INDEX idx_users_username ON users(username)");
        } catch (\Exception $e) {
            // Column might already exist, try to just populate and add index
            try {
                DB::statement("UPDATE users SET username = identifier");
                DB::statement("CREATE UNIQUE INDEX idx_users_username ON users(username)");
            } catch (\Exception $e2) {
                // Index might already exist, just ensure data is populated
                DB::statement("UPDATE users SET username = identifier");
            }
        }
        
        // Add phone to users table (nullable, after username)
        try {
            DB::statement("ALTER TABLE users ADD COLUMN phone VARCHAR(50) NULL DEFAULT NULL AFTER username");
        } catch (\Exception $e) {
            // Column might already exist
        }
        
        // Add nis_nisn to student_profiles table (unique, nullable)
        try {
            DB::statement("ALTER TABLE student_profiles ADD COLUMN nis_nisn VARCHAR(50) NULL DEFAULT NULL");
            DB::statement("CREATE UNIQUE INDEX idx_student_profiles_nis_nisn ON student_profiles(nis_nisn)");
        } catch (\Exception $e) {
            // Column or index might already exist
            try {
                DB::statement("CREATE UNIQUE INDEX idx_student_profiles_nis_nisn ON student_profiles(nis_nisn)");
            } catch (\Exception $e2) {
                // Index might already exist
            }
        }
        
        // Add nip to staff_profiles table (unique, nullable)
        try {
            DB::statement("ALTER TABLE staff_profiles ADD COLUMN nip VARCHAR(50) NULL DEFAULT NULL");
            DB::statement("CREATE UNIQUE INDEX idx_staff_profiles_nip ON staff_profiles(nip)");
        } catch (\Exception $e) {
            // Column or index might already exist
            try {
                DB::statement("CREATE UNIQUE INDEX idx_staff_profiles_nip ON staff_profiles(nip)");
            } catch (\Exception $e2) {
                // Index might already exist
            }
        }
    }
}