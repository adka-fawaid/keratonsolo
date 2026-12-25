<?php

namespace App\Services;

class FinancialCalculationService
{
    /**
     * Workbook formulas: tax applies to domestic plus student ticket value. Guide count
     * includes domestic, student, and foreign tickets; camera tickets never create a guide.
     * Nett income 1 excludes lunch, while Nett income 2 subtracts daily lunch cost.
     * KGPH tax columns apply to domestic/student guide tickets; KGPH net deposit uses
     * total guide value (including foreign) minus guide fee and lunch.
     *
     * @param  array{domestic?: int, student?: int, foreign?: int, camera?: int}  $quantities
     * @return array<string, int>
     */
    public function calculate(array $quantities, int $lunch = 0, array $rates = [], array $amounts = []): array
    {
        $domestic = $quantities['domestic'] ?? 0;
        $student = $quantities['student'] ?? 0;
        $foreign = $quantities['foreign'] ?? 0;
        $camera = $quantities['camera'] ?? 0;
        $domesticAmount = $amounts['domestic'] ?? $domestic * ($rates['domestic_price'] ?? 35000);
        $studentAmount = $amounts['student'] ?? $student * ($rates['student_price'] ?? 25000);
        $foreignAmount = $amounts['foreign'] ?? $foreign * ($rates['foreign_price'] ?? 60000);
        $cameraAmount = $amounts['camera'] ?? $camera * ($rates['camera_price'] ?? 50000);
        $domesticStudentAmount = $domesticAmount + $studentAmount;
        $tax = (int) round($domesticStudentAmount * (($rates['tax_rate'] ?? 10) / 100));
        $guideRate = $rates['guide_rate'] ?? 10000;
        $guideFeePercentage = $rates['guide_fee_percentage'] ?? 50;
        $guideDomesticStudentCount = $domestic + $student;
        $guideCount = $guideDomesticStudentCount + $foreign;
        $guideTaxableAmount = $guideDomesticStudentCount * $guideRate;
        $guideTax = (int) round($guideTaxableAmount * (($rates['tax_rate'] ?? 10) / 100));
        $guideAmount = $guideCount * $guideRate;
        $guideFee = (int) round($guideAmount * ($guideFeePercentage / 100));
        $grossAmount = $domesticStudentAmount + $foreignAmount + $cameraAmount;
        $nettIncome1 = $grossAmount - $guideFee;

        $sinuhunAmount = $domestic * ($rates['sinuhun_tariff'] ?? 15000);
        $sasonoDomestic = $domestic * ($rates['sasono_domestic_tariff'] ?? 10000);
        $sasonoStudent = $student * ($rates['sasono_student_tariff'] ?? 15000);
        $sasonoForeign = $foreign * ($rates['sasono_foreign_tariff'] ?? 50000);
        $sasonoCamera = $camera * ($rates['sasono_camera_tariff'] ?? 50000);

        return [
            'domestic_quantity' => $domestic,
            'domestic_amount' => $domesticAmount,
            'student_quantity' => $student,
            'student_amount' => $studentAmount,
            'domestic_student_quantity' => $guideDomesticStudentCount,
            'domestic_student_amount' => $domesticStudentAmount,
            'tax' => $tax,
            'after_tax' => $domesticStudentAmount - $tax,
            'foreign_quantity' => $foreign,
            'foreign_amount' => $foreignAmount,
            'camera_quantity' => $camera,
            'camera_amount' => $cameraAmount,
            'guide_count' => $guideCount,
            'guide_amount' => $guideAmount,
            'guide_taxable_amount' => $guideTaxableAmount,
            'guide_tax' => $guideTax,
            'guide_after_tax' => $guideTaxableAmount - $guideTax,
            'guide_fee' => $guideFee,
            'lunch' => $lunch,
            'gross_amount' => $grossAmount,
            'nett_income_1' => $nettIncome1,
            'nett_income_2' => $nettIncome1 - $lunch,
            'sinuhun_amount' => $sinuhunAmount,
            'sinuhun_tax' => (int) round($sinuhunAmount * (($rates['tax_rate'] ?? 10) / 100)),
            'sinuhun_after_tax' => $sinuhunAmount - (int) round($sinuhunAmount * (($rates['tax_rate'] ?? 10) / 100)),
            'sasono_domestic_amount' => $sasonoDomestic,
            'sasono_domestic_tax' => (int) round($sasonoDomestic * (($rates['tax_rate'] ?? 10) / 100)),
            'sasono_domestic_after_tax' => $sasonoDomestic - (int) round($sasonoDomestic * (($rates['tax_rate'] ?? 10) / 100)),
            'sasono_student_amount' => $sasonoStudent,
            'sasono_student_tax' => (int) round($sasonoStudent * (($rates['tax_rate'] ?? 10) / 100)),
            'sasono_student_after_tax' => $sasonoStudent - (int) round($sasonoStudent * (($rates['tax_rate'] ?? 10) / 100)),
            'sasono_foreign_amount' => $sasonoForeign,
            'sasono_camera_amount' => $sasonoCamera,
            'sasono_amount' => $sasonoDomestic + $sasonoStudent + $sasonoForeign + $sasonoCamera,
            'sasono_tax' => (int) round(($sasonoDomestic + $sasonoStudent) * (($rates['tax_rate'] ?? 10) / 100)),
            'sasono_after_tax' => $sasonoDomestic + $sasonoStudent + $sasonoForeign + $sasonoCamera - (int) round(($sasonoDomestic + $sasonoStudent) * (($rates['tax_rate'] ?? 10) / 100)),
            'kgph_net_deposit' => $guideAmount - $guideFee - $lunch,
        ];
    }
}
