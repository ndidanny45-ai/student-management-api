<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/Database.php';
$db=Database::connection();
$db->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role=VALUES(role),is_active=1')
  ->execute(['System Administrator','admin@student.local',password_hash('Admin@123',PASSWORD_DEFAULT),'administrator']);
$db->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),role=VALUES(role),is_active=1')
  ->execute(['Demo Teacher','teacher@student.local',password_hash('Teacher@123',PASSWORD_DEFAULT),'teacher']);
$students = [
    ['Demo Student', 'student@student.local', 'STU-DEMO-001'],
    ['Aline Mukamana', 'student01@student.local', 'STU-DEMO-002'],
    ['Amani Niyonzima', 'student02@student.local', 'STU-DEMO-003'],
    ['Claudine Uwase', 'student03@student.local', 'STU-DEMO-004'],
    ['Eric Hakizimana', 'student04@student.local', 'STU-DEMO-005'],
    ['Fabrice Irakoze', 'student05@student.local', 'STU-DEMO-006'],
    ['Grace Ingabire', 'student06@student.local', 'STU-DEMO-007'],
    ['Jean Bosco Tuyisenge', 'student07@student.local', 'STU-DEMO-008'],
    ['Merveille Uwamahoro', 'student08@student.local', 'STU-DEMO-009'],
    ['Patrick Habimana', 'student09@student.local', 'STU-DEMO-010'],
];

$userStatement = $db->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),password_hash=VALUES(password_hash),role=VALUES(role),is_active=1');
$studentStatement = $db->prepare('INSERT INTO students(user_id,student_number,department,level) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),department=VALUES(department),level=VALUES(level),is_active=1');
foreach ($students as [$fullName, $email, $studentNumber]) {
    $userStatement->execute([$fullName, $email, password_hash('Student@123', PASSWORD_DEFAULT), 'student']);
    $studentUser = $db->prepare('SELECT id FROM users WHERE email=?');
    $studentUser->execute([$email]);
    $studentUserId = $studentUser->fetchColumn();
    $studentStatement->execute([$studentUserId, $studentNumber, 'Information Technology', 'Level 7']);
}
echo "Seed complete. Admin: admin@student.local / Admin@123\nTeacher: teacher@student.local / Teacher@123\n";
echo "Student: student@student.local / Student@123\n";
echo "Additional demo students: student01@student.local through student09@student.local / Student@123\n";
