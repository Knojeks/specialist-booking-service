EXPLAIN (ANALYZE, BUFFERS)
SELECT appointment_slots.*
FROM appointment_slots
WHERE doctor_id = 1
  AND starts_at >= TIMESTAMPTZ '2026-12-09 00:00:00+04'
  AND starts_at < TIMESTAMPTZ '2026-12-10 00:00:00+04'
  AND starts_at > CURRENT_TIMESTAMP
  AND NOT EXISTS (
      SELECT 1
      FROM appointments
      WHERE appointments.appointment_slot_id = appointment_slots.id
        AND appointments.cancelled_at IS NULL
  )
ORDER BY starts_at;