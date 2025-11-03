<?php
// Utilidades para manejo de fechas con reglas de negocio específicas
// - Suma de meses con regla de fin de mes
// - Cálculos de fechas para suscripciones

class Dates
{
    /**
     * Suma meses a una fecha aplicando regla de fin de mes
     * Si el día no existe en el mes destino, usa el último día del mes
     *
     * @param string $date Fecha en formato Y-m-d
     * @param int $months Número de meses a sumar
     * @return string Fecha resultante en formato Y-m-d
     */
    public static function addMonths(string $date, int $months): string
    {
        $dateTime = new DateTime($date);
        $originalDay = (int)$dateTime->format('d');

        // Sumar los meses
        $dateTime->add(new DateInterval("P{$months}M"));

        // Verificar si el día cambió por la regla de fin de mes
        $newDay = (int)$dateTime->format('d');

        // Si el día cambió, significa que no existe ese día en el mes destino
        // Ajustar al último día del mes
        if ($newDay !== $originalDay) {
            $dateTime->modify('last day of previous month');
        }

        return $dateTime->format('Y-m-d');
    }

    /**
     * Calcula la nueva fecha de próximo pago según el ciclo de la suscripción
     *
     * @param string $currentDate Fecha actual de próximo pago (Y-m-d)
     * @param int $monthsPaid Meses pagados
     * @param string $cycle Ciclo de la suscripción ('monthly' o 'annual')
     * @return string Nueva fecha de próximo pago
     */
    public static function calculateNextPayment(string $currentDate, int $monthsPaid, string $cycle): string
    {
        $monthsToAdd = $cycle === 'annual' ? $monthsPaid * 12 : $monthsPaid;
        return self::addMonths($currentDate, $monthsToAdd);
    }

    /**
     * Verifica si una fecha está próxima a vencer (7 días o menos)
     *
     * @param string $date Fecha a verificar (Y-m-d)
     * @param string $referenceDate Fecha de referencia (default: hoy)
     * @return bool True si está próxima a vencer
     */
    public static function isNearDue(string $date, string $referenceDate = null): bool
    {
        $referenceDate = $referenceDate ?: date('Y-m-d');
        $dateTime = new DateTime($date);
        $refDateTime = new DateTime($referenceDate);

        $diff = $refDateTime->diff($dateTime);

        // Si ya pasó la fecha, no está "próxima" sino vencida
        if ($dateTime < $refDateTime) {
            return false;
        }

        // Próxima a vencer si faltan 7 días o menos
        return $diff->days <= 7;
    }

    /**
     * Verifica si una fecha ya venció
     *
     * @param string $date Fecha a verificar (Y-m-d)
     * @param string $referenceDate Fecha de referencia (default: hoy)
     * @return bool True si ya venció
     */
    public static function isOverdue(string $date, string $referenceDate = null): bool
    {
        $referenceDate = $referenceDate ?: date('Y-m-d');
        return $date < $referenceDate;
    }

    /**
     * Obtiene el estado de una suscripción basado en la fecha de próximo pago
     *
     * @param string $nextPaymentDate Fecha de próximo pago (Y-m-d)
     * @param bool $isActive Si la suscripción está activa
     * @return string Estado: 'activa', 'proxima_vencer', 'vencida', 'pausada', 'cancelada'
     */
    public static function getSubscriptionStatus(string $nextPaymentDate, bool $isActive): string
    {
        if (!$isActive) {
            return 'pausada';
        }

        if (self::isOverdue($nextPaymentDate)) {
            return 'vencida';
        }

        if (self::isNearDue($nextPaymentDate)) {
            return 'proxima_vencer';
        }

        return 'activa';
    }

    /**
     * Obtiene la fecha actual en el timezone de Guatemala
     *
     * @return string Fecha actual en formato Y-m-d
     */
    public static function getCurrentDate(): string
    {
        $timezone = new DateTimeZone('America/Guatemala');
        $date = new DateTime('now', $timezone);
        return $date->format('Y-m-d');
    }

    /**
     * Suma días a una fecha
     *
     * @param string $date Fecha en formato Y-m-d
     * @param int $days Número de días a sumar
     * @return string Fecha resultante en formato Y-m-d
     */
    public static function addDays(string $date, int $days): string
    {
        $dateTime = new DateTime($date);
        $dateTime->add(new DateInterval("P{$days}D"));
        return $dateTime->format('Y-m-d');
    }

    /**
     * Obtiene la fecha actual (HOY) en timezone Guatemala
     *
     * @return DateTimeImmutable Fecha inmutable de hoy en Guatemala
     */
    public static function todayGT(): DateTimeImmutable
    {
        $timezone = new DateTimeZone('America/Guatemala');
        return new DateTimeImmutable('now', $timezone);
    }

    /**
     * Obtiene el rango de próximos 7 días desde una fecha base
     *
     * @param DateTimeImmutable $today Fecha base (normalmente hoy)
     * @return array{from: DateTimeImmutable, to: DateTimeImmutable} Rango de fechas
     */
    public static function rangeNext7(DateTimeImmutable $today): array
    {
        $timezone = $today->getTimezone();

        return [
            'from' => $today->add(new DateInterval('P1D')), // HOY + 1 día
            'to' => $today->add(new DateInterval('P7D'))    // HOY + 7 días
        ];
    }

    /**
     * Convierte DateTimeImmutable a string Y-m-d
     *
     * @param DateTimeImmutable $date Fecha a convertir
     * @return string Fecha en formato Y-m-d
     */
    public static function toDateString(DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d');
    }

    /**
     * Convierte DateTimeImmutable a string Y-m-d H:i:s
     *
     * @param DateTimeImmutable $date Fecha a convertir
     * @return string Fecha en formato Y-m-d H:i:s
     */
    public static function toDateTimeString(DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Crea DateTimeImmutable desde string Y-m-d en timezone Guatemala
     *
     * @param string $dateString Fecha en formato Y-m-d
     * @return DateTimeImmutable Fecha inmutable en Guatemala
     */
    public static function fromDateStringGT(string $dateString): DateTimeImmutable
    {
        $timezone = new DateTimeZone('America/Guatemala');
        return new DateTimeImmutable($dateString, $timezone);
    }
}
