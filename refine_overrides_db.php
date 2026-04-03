<?php
require_once 'config/Database.php';
$conn = (new Database())->conn;
mysqli_report(MYSQLI_REPORT_OFF); // Disable exceptions for manual handling

echo "--- Refinement Started ---\n";

// 1. Column Updates
$updates = [
    "ALTER TABLE schedule_overrides MODIFY COLUMN new_course VARCHAR(255) NULL",
    "ALTER TABLE schedule_overrides ADD COLUMN extension_minutes INT DEFAULT 0 AFTER new_course",
    "ALTER TABLE schedule_overrides ADD COLUMN IF NOT EXISTS extension_minutes INT DEFAULT 0 AFTER new_course" // Fallback
];

foreach ($updates as $sql) {
    if ($conn->query($sql)) {
        echo "✅ SUCCESS: $sql\n";
    } else {
        echo "ℹ️ SKIP/INFO: " . $conn->error . "\n";
    }
}

// 2. Index Refinement
// Drop existing index if it might be different, then recreate
$conn->query("DROP INDEX idx_override_class_date ON schedule_overrides");
if ($conn->query("CREATE INDEX idx_override_class_date ON schedule_overrides(class_id, override_date)")) {
    echo "✅ SUCCESS: Created index idx_override_class_date\n";
} else {
    echo "❌ ERROR: " . $conn->error . "\n";
}

// 3. Constraints
$conn->query("ALTER TABLE schedule_overrides ADD CONSTRAINT fk_override_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE");
$conn->query("ALTER TABLE schedule_overrides ADD CONSTRAINT fk_override_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL");

echo "--- Refinement Complete ---\n";
