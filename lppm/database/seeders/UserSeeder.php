<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin LPPM
        User::updateOrCreate(
            ['email' => 'admin@lppm.ac.id'],
            [
                'name' => 'Admin LPPM',
                'password' => Hash::make('admin123'),
                'nidn' => null,
                'jabatan_fungsional' => null,
                'bidang_keilmuan' => null,
                'status' => 'aktif',
                'is_dosen_tetap' => false,
                'annual_research_completed' => false,
                'last_research_year' => null,
            ]
        );

        // Sample Dosen Tetap
        $dosenData = [
            [
                'name' => 'Dr. Ahmad Fauzi, M.Pd.I',
                'email' => 'ahmad.fauzi@lppm.ac.id',
                'nidn' => '0123456789',
                'jabatan_fungsional' => 'lektor',
                'bidang_keilmuan' => 'pendidikan_islam',
                'is_dosen_tetap' => true,
                'annual_research_completed' => true,
                'last_research_year' => 2024,
            ],
            [
                'name' => 'Dr. Siti Aisyah, M.A',
                'email' => 'siti.aisyah@lppm.ac.id',
                'nidn' => '0123456790',
                'jabatan_fungsional' => 'lektor_kepala',
                'bidang_keilmuan' => 'studi_islam',
                'is_dosen_tetap' => true,
                'annual_research_completed' => false,
                'last_research_year' => 2023,
            ],
            [
                'name' => 'Prof. Dr. Muhammad Alwi, M.Ag',
                'email' => 'muhammad.alwi@lppm.ac.id',
                'nidn' => '0123456791',
                'jabatan_fungsional' => 'guru_besar',
                'bidang_keilmuan' => 'alquran_tafsir',
                'is_dosen_tetap' => true,
                'annual_research_completed' => true,
                'last_research_year' => 2024,
            ],
            [
                'name' => 'Dr. Fatimah Zahra, M.E.I',
                'email' => 'fatimah.zahra@lppm.ac.id',
                'nidn' => '0123456792',
                'jabatan_fungsional' => 'lektor',
                'bidang_keilmuan' => 'hukum_ekonomi_syariah',
                'is_dosen_tetap' => true,
                'annual_research_completed' => false,
                'last_research_year' => null,
            ],
            [
                'name' => 'Ustad Yusuf Rahman, M.Pd.I',
                'email' => 'yusuf.rahman@lppm.ac.id',
                'nidn' => '0123456793',
                'jabatan_fungsional' => 'asisten_ahli',
                'bidang_keilmuan' => 'mpi',
                'is_dosen_tetap' => true,
                'annual_research_completed' => true,
                'last_research_year' => 2024,
            ],
        ];

        foreach ($dosenData as $dosen) {
            User::updateOrCreate(
                ['email' => $dosen['email']],
                array_merge($dosen, [
                    'password' => Hash::make('password123'),
                    'status' => 'aktif',
                ])
            );
        }

        // Sample Non-Dosen Tetap
        User::updateOrCreate(
            ['email' => 'ahmad.zainuddin@lppm.ac.id'],
            [
                'name' => 'Ahmad Zainuddin, S.Pd.I',
                'password' => Hash::make('password123'),
                'nidn' => '0123456794',
                'jabatan_fungsional' => 'asisten_ahli',
                'bidang_keilmuan' => 'pendidikan_islam',
                'status' => 'aktif',
                'is_dosen_tetap' => false,
                'annual_research_completed' => false,
                'last_research_year' => null,
            ]
        );
    }
}
