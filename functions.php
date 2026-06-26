<?php

/**
 *
 * @param float $voltage Voltage in Volts
 * @param float $current Current in Amperes
 * @return float Power in Wh
 */
function calculatePower(float $voltage, float $current): float
{
    return $voltage * $current;
}

/**
 *
 * @param float $powerWh Power in Wh
 * @param int   $hour     Number of hours
 * @return float Energy in kWh
 */
function calculateEnergy(float $powerWh, int $hour): float
{
    return ($powerWh * $hour) / 1000;
}

/**
 *
 * @param float $energyKwh Energy in kWh
 * @param float $rateSen   Current rate in sen/kWh
 * @return float Total in RM
 */
function calculateTotal(float $energyKwh, float $rateSen): float
{
    return $energyKwh * ($rateSen / 100);
}

/**
 *
 * @param float $voltage
 * @param float $current
 * @param float $rateSen Current rate in sen/kWh
 * @return array List of rows: ['hour' => int, 'energy' => float, 'total' => float]
 */
function buildHourlyTable(float $voltage, float $current, float $rateSen): array
{
    $power = calculatePower($voltage, $current);
    $rows  = [];

    for ($hour = 1; $hour <= 24; $hour++) {
        $energy = calculateEnergy($power, $hour);
        $total  = calculateTotal($energy, $rateSen);

        $rows[] = [
            'hour'   => $hour,
            'energy' => $energy,
            'total'  => $total,
        ];
    }

    return $rows;
}