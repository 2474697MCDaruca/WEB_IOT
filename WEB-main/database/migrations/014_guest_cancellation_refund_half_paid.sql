UPDATE cancellation_settlements
SET non_refundable_fee = FLOOR(paid_at_cancel * 50) / 100
WHERE status = 'review_required';

INSERT INTO cancellation_settlements (
    reservation_id, paid_at_cancel, non_refundable_fee, status
)
SELECT
    r.id,
    COALESCE(p.paid, 0),
    FLOOR(COALESCE(p.paid, 0) * 50) / 100,
    CASE WHEN COALESCE(p.paid, 0) > 0 THEN 'review_required' ELSE 'no_payment' END
FROM reservations r
LEFT JOIN (
    SELECT reservation_id, SUM(amount) AS paid
    FROM payments
    WHERE voided_at IS NULL
    GROUP BY reservation_id
) p ON p.reservation_id = r.id
WHERE r.status = 'cancelled'
  AND r.cancellation_origin = 'guest'
  AND NOT EXISTS (
      SELECT 1
      FROM cancellation_settlements s
      WHERE s.reservation_id = r.id
  );
