<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\Sop;
use Illuminate\Database\Seeder;

class PrototypeSeeder extends Seeder
{
    /**
     * The SOP and form catalogue for PT Lixicon Indonesia, transcribed from the
     * controlled master list (inject-data.md).
     *
     * Codes are stored the way the master list writes them, minus the revision
     * suffix: F-PRC-01.01.Rev.1 is filed as F-PRC-01.01 with current_revision
     * Rev.1, and SOP-HRD-01/Rev.1 as SOP-HRD-01 with Rev.1. A revision bump
     * then edits one field instead of renaming the document.
     *
     * Two SOPs list F-HSE-01.02 (Incident Investigation Report): SOP-HSE-01,
     * whose code prefix owns it, and SOP-ABMS-03, which reuses it. form_code is
     * unique, so it is filed once, under SOP-HSE-01.
     */
    public function run(): void
    {
        // Never re-seed a catalogue someone has curated. Once any SOP exists,
        // the document controller owns this list, and resurrecting SOPs they
        // deleted would be worse than doing nothing.
        if (Sop::exists()) {
            $this->command?->info('SOPs already present - catalogue seeding skipped.');

            return;
        }

        foreach ($this->catalogue() as $entry) {
            $sop = Sop::firstOrCreate(
                ['sop_code' => $entry['sop_code']],
                [
                    'sop_name' => $entry['sop_name'],
                    'current_revision' => $entry['sop_revision'] ?? 'Rev.0',
                ]
            );

            foreach ($entry['forms'] as $form) {
                Form::firstOrCreate(
                    ['form_code' => $form[0]],
                    [
                        'sop_id' => $sop->id,
                        'form_name' => $form[1],
                        'current_revision' => $form[2] ?? 'Rev.0',
                    ]
                );
            }
        }
    }

    /**
     * Each form is [code, name], or [code, name, revision] where the master
     * list gives something other than Rev.0. sop_revision is omitted where the
     * master list writes no suffix (IMM-01, SOP-ABMS-04); those default to
     * Rev.0.
     *
     * @return array<int, array{sop_code: string, sop_revision?: string, sop_name: string, forms: array<int, array<int, string>>}>
     */
    private function catalogue(): array
    {
        return [
            [
                'sop_code' => 'IMM-01',
                'sop_name' => 'Integrated Management Manual',
                'forms' => [],
            ],
            [
                'sop_code' => 'SOP-ENG-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Control of Design & Development',
                'forms' => [
                    ['F-ENG-01.01', 'Shedule Shop Drawing'],
                ],
            ],
            [
                'sop_code' => 'SOP-COMC-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Customer Order, Feedback, and Satisfaction Monitoring',
                'forms' => [
                    ['F-COMC-01.01', 'Customer Satisfaction Survey'],
                ],
            ],
            [
                'sop_code' => 'SOP-HRD-01',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Recruitment',
                'forms' => [
                    ['F-HRD-01.01', 'Manpower Request (Permintaan Karyawan)'],
                    ['F-HRD-01.02', 'Interview Candidate (Panggilan Calon Karyawan)'],
                    ['F-HRD-01.03', 'Personal Data (Data pribadi)'],
                    ['F-HRD-01.04', 'Interview Results (Hasil wawancara)'],
                    ['F-HRD-01.05', 'Medical Referral (Pengantar Kesehatan)'],
                    ['F-HRD-01.06', 'New Employee Orientation (Orientasi Karyawan Baru)'],
                    ['F-HRD-01.07', 'Job Placement (Penempatan Kerja)'],
                    ['F-HRD-01.08', 'Probation Period Expiry (Habis Masa Percobaan)'],
                    ['F-HRD-01.09', 'Warning Letter (SP : Surat Peringatan)'],
                    ['F-HRD-01.10', 'Mutation/Promotion/Rotation/Demotion'],
                    ['F-HRD-01.11', 'Change Proposal (usulan Perubahan)'],
                    ['F-HRD-01.12', 'End of Contract (Habis Kontrak)'],
                    ['F-HRD-01.13', 'Termination of Employment (Berakhir Hubungan Kerja)'],
                ],
            ],
            [
                'sop_code' => 'SOP-HRD-02',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Matrix, Competency, and Performance Evaluation',
                'forms' => [
                    ['F-HRD-02.01', 'Competency Matrix'],
                    ['F-HRD-02.02', 'EVP Staff/Admin'],
                    ['F-HRD-02.03', 'EVP SPV/Eng/QC'],
                ],
            ],
            [
                'sop_code' => 'SOP-HRD-03',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Training',
                'forms' => [
                    ['F-HRD-03.01', 'Training Plan (Rencana Pelatihan)'],
                    ['F-HRD-03.02', 'Attendance Form (Formulir Kehadiran)'],
                    ['F-HRD-03.03', 'Training Report (Laporan Pelatihan)'],
                    ['F-HRD-03.04', 'Training Review (Ulasan Pelatihan)'],
                ],
            ],
            [
                'sop_code' => 'SOP-PRO-01',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Control of Project and Services',
                'forms' => [],
            ],
            [
                'sop_code' => 'SOP-PRC-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Purchasing and External Provider Control',
                'forms' => [
                    ['F-PRC-01.01', 'Purchase Order', 'Rev.1'],
                    ['F-PRC-01.02', 'Approved External Provider List'],
                    ['F-PRC-01.03', 'External Provider Assessment & Quality Control'],
                    ['F-PRC-01.04', 'External Provider Performance Evaluation'],
                    ['F-PRC-01.05', 'Purchase Request Form', 'Rev.1'],
                    ['F-PRC-01.06', 'Project Purchase Request', 'Rev.1'],
                ],
            ],
            [
                'sop_code' => 'SOP-MR-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Management Review',
                'forms' => [
                    ['F-MR-01.01', 'Management Review Meeting'],
                ],
            ],
            [
                'sop_code' => 'SOP-DOC-01',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Control of Documentation',
                'forms' => [
                    ['F-DOC-01.01', 'Master List Document'],
                    ['F-DOC-01.02', 'Controlled Document Distribution Log'],
                    ['F-DOC-01.03', 'Change Request Form'],
                ],
            ],
            [
                'sop_code' => 'SOP-MRO-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Management of Risks and Opportunities',
                'forms' => [
                    ['F-MRO-01.01', 'Risk & Opportunities Assesment (Top Management)'],
                    ['F-MRO-01.02', 'Risk & Opportunities Assesment (Fnc Dept.)'],
                    ['F-MRO-01.03', 'Risk & Opportunities Assesment (Commersial Dept.)', 'Rev.1'],
                    ['F-MRO-01.04', 'Risk & Opportunities Assesment (HR Dept.)', 'Rev.1'],
                    ['F-MRO-01.05', 'Risk & Opportunities Assesment (PCR Dept.)', 'Rev.1'],
                    ['F-MRO-01.06', 'Risk & Opportunities Assesment (FAC Dept.)', 'Rev.1'],
                    ['F-MRO-01.07', 'Risk & Opportunities Assesment (HSE Dept.)', 'Rev.1'],
                    ['F-MRO-01.08', 'Risk & Opportunities Assesment (Project Dept.)', 'Rev.1'],
                ],
            ],
            [
                'sop_code' => 'SOP-NCR-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Nonconformity and Corrective Action',
                'forms' => [
                    ['F-NCR-01.01', 'Non-conformity Report'],
                ],
            ],
            [
                'sop_code' => 'SOP-COMM-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Communication Participation and Consultation',
                'forms' => [
                    ['F-COMM-01.01', 'Weekly Meeting'],
                    ['F-COMM-01.02', 'Induction Form'],
                    ['F-COMM-01.03', 'Toolbox Meeting Report'],
                    ['F-COMM-01.04', 'Absensi Toolbox Meeting'],
                ],
            ],
            [
                'sop_code' => 'SOP-MTN-01',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Maintenance Process',
                'forms' => [
                    ['F-MTN-01.01', 'Equipment Malfunction Report'],
                    ['F-MTN-01.02', 'Facility Checklist Form'],
                    ['F-MTN-01.03', 'Heavy Equipment Inspection Checklist Form'],
                    ['F-MTN-01.04', 'Periodic Service Checklist Form'],
                    ['F-MTN-01.05', 'Master Maintenance Plan'],
                ],
            ],
            [
                'sop_code' => 'SOP-STR-01',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Materials Handling & Storage',
                'forms' => [
                    ['F-STR-01.01', 'PPE Receipt Form'],
                    ['F-STR-01.02', 'PPE Stock Inventory'],
                    ['F-STR-01.03', 'Equipment List'],
                ],
            ],
            [
                'sop_code' => 'SOP-MOC-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Management of Changes',
                'forms' => [],
            ],
            [
                'sop_code' => 'SOP-ABMS-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Due Diligence',
                'forms' => [
                    ['F-ABMS-01.01', 'Due Diligence Checklist Initial Screening'],
                    ['F-ABMS-01.02', 'Due Diligence Report'],
                ],
            ],
            [
                'sop_code' => 'SOP-ABMS-02',
                'sop_revision' => 'Rev.1',
                'sop_name' => 'Whistleblowing and Anti-Bribery Reporting',
                'forms' => [
                    ['F-ABMS-WB-01.01', 'ABMS Reporting Register'],
                ],
            ],
            [
                'sop_code' => 'SOP-ABMS-03',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Bribery Environmental & OH&S Incident Investigation',
                'forms' => [
                    ['F-ABMS-INV-01.01', 'Bribery, Environmental & OH&S Case Register'],
                    ['F-ABMS-INV-01.02', 'Bribery/ Corruption Indication Investigation Report'],
                    // The master list also lists F-HSE-01.02 here. It is filed
                    // under SOP-HSE-01, which owns the code.
                ],
            ],
            [
                'sop_code' => 'SOP-ABMS-04',
                'sop_name' => 'Financial and Non-Financial Control',
                'forms' => [],
            ],
            [
                'sop_code' => 'SOP-HSE-01',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Emergency Preparedness and responses',
                'forms' => [
                    ['F-HSE-01.01', 'Emergency Drill Report'],
                    ['F-HSE-01.02', 'Incident Investigation Report'],
                    ['F-HSE-01.03', 'BA Kecelakaan Kerja'],
                    ['F-HSE-01.04', 'Near Miss Form'],
                ],
            ],
            [
                'sop_code' => 'SOP-HSE-02',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Legislative & Legal Compliance',
                'forms' => [
                    ['F-HSE-02.01', 'Legal & Other Requirements Register'],
                    ['F-HSE-02.02', 'Legislative Change Notice'],
                    ['F-HSE-02.03', 'Compliance Evaluation Report'],
                ],
            ],
            [
                'sop_code' => 'SOP-HSE-03',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Management of Hazardous & Toxic (B3)',
                'forms' => [
                    ['F-HSE-03-01', 'Log Book Limbah'],
                    ['F-HSE-03-02', 'Hazardous Waste Storage Log'],
                ],
            ],
            [
                'sop_code' => 'SOP-HSE-04',
                'sop_revision' => 'Rev.0',
                'sop_name' => 'Hazard Identification, Risk Assessment, and Determining Control (HIRADC) and Environmental Aspect-Impact Identification',
                'forms' => [
                    ['F-HSE-04.01', 'Hazard Identification, Risk Assessment, and Determining Control (HIRADC)'],
                    ['F-HSE-04.02', 'Environmental Aspect and Impact Assesment'],
                ],
            ],
        ];
    }
}
