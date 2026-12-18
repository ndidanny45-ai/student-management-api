<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Api.php';
require_once __DIR__ . '/../src/Auth.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

set_exception_handler(function (Throwable $e): never {
    error_log($e->getMessage());
    Api::json(null, 500, 'An internal server error occurred.');
});

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$path = preg_replace('#^/student_management_api#', '', $path);
$path = preg_replace('#^/api#', '', $path);
$path = '/' . trim($path, '/');
$parts = $path === '/' ? [] : explode('/', trim($path, '/'));
$body = in_array($method, ['POST', 'PUT'], true) ? Api::input() : [];
$db = Database::connection();

function row(string $sql, array $params = []): ?array { $s=Database::connection()->prepare($sql); $s->execute($params); return $s->fetch() ?: null; }
function rows(string $sql, array $params = []): array { $s=Database::connection()->prepare($sql); $s->execute($params); return $s->fetchAll(); }
function idPart(array $parts): ?int { return isset($parts[1]) && ctype_digit($parts[1]) ? (int)$parts[1] : null; }

if ($method === 'GET' && $path === '/') Api::json(['name'=>'Student Management System API','version'=>'1.0.0','documentation'=>'/openapi.yaml']);
if ($method === 'GET' && $path === '/health') Api::json(['status'=>'ok','database'=>'connected']);

if ($parts === ['auth','register'] && $method === 'POST') {
    $user = Auth::user();
    if ($user && $user['role'] !== 'administrator') Api::json(null, 403, 'Only an administrator can create privileged accounts.');
    Api::requireFields($body, ['full_name','email','password']); Api::validateEmail((string)$body['email']);
    $role = $body['role'] ?? 'student';
    if (!in_array($role, ['administrator','teacher','student'], true)) Api::json(null, 422, 'Invalid role.');
    if (row('SELECT id FROM users WHERE email=?', [$body['email']])) Api::json(null, 409, 'Email already exists.');
    $s=$db->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?)');
    $s->execute([trim($body['full_name']), strtolower(trim($body['email'])), password_hash($body['password'], PASSWORD_DEFAULT), $role]);
    Api::json(['id'=>(int)$db->lastInsertId(),'email'=>$body['email'],'role'=>$role], 201, 'Account created successfully.');
}
if ($parts === ['auth','login'] && $method === 'POST') {
    Api::requireFields($body, ['email','password']); $user=row('SELECT * FROM users WHERE email=? AND is_active=1',[strtolower(trim($body['email']))]);
    if (!$user || !password_verify((string)$body['password'], $user['password_hash'])) Api::json(null, 401, 'Invalid email or password.');
    $token=bin2hex(random_bytes(32)); $ttl=(require __DIR__.'/../config/config.php')['token_ttl_hours'];
    $s=$db->prepare('INSERT INTO api_tokens(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(), INTERVAL ? HOUR))'); $s->execute([$user['id'],hash('sha256',$token),$ttl]);
    Api::json(['token'=>$token,'token_type'=>'Bearer','expires_in_hours'=>$ttl,'user'=>['id'=>(int)$user['id'],'full_name'=>$user['full_name'],'email'=>$user['email'],'role'=>$user['role']]],200,'Login successful.');
}
if ($parts === ['me'] && $method === 'GET') Api::json(Auth::requireUser());

if (($parts[0] ?? null) === 'students') {
    $user=Auth::requireUser(['administrator','teacher','student']); $id=idPart($parts);
    if ($method==='GET' && !$id) { $data=$user['role']==='student' ? rows('SELECT s.id,s.student_number,s.department,s.level,u.full_name,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.user_id=? AND s.is_active=1',[$user['id']]) : rows('SELECT s.id,s.student_number,s.department,s.level,u.full_name,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.is_active=1 ORDER BY s.id DESC'); Api::json($data); }
    if ($method==='GET' && $id) { $data=row('SELECT s.id,s.user_id,s.student_number,s.department,s.level,s.created_at,u.full_name,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.id=? AND s.is_active=1',[$id]); if(!$data) Api::json(null,404,'Student not found.'); if($user['role']==='student' && (int)$data['user_id']!==(int)$user['id']) Api::json(null,403,'You can only view your own profile.'); Api::json($data); }
    if ($method==='POST') { Auth::requireUser(['administrator']); Api::requireFields($body,['full_name','email','password','student_number','department','level']); Api::validateEmail($body['email']); if(row('SELECT id FROM users WHERE email=?',[$body['email']])||row('SELECT id FROM students WHERE student_number=?',[$body['student_number']])) Api::json(null,409,'Email or student number already exists.'); $db->beginTransaction(); $s=$db->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,"student")');$s->execute([$body['full_name'],strtolower($body['email']),password_hash($body['password'],PASSWORD_DEFAULT)]);$uid=(int)$db->lastInsertId();$s=$db->prepare('INSERT INTO students(user_id,student_number,department,level) VALUES(?,?,?,?)');$s->execute([$uid,$body['student_number'],$body['department'],$body['level']]);$db->commit();Api::json(['id'=>(int)$db->lastInsertId(),'user_id'=>$uid,'student_number'=>$body['student_number']],201,'Student created successfully.'); }
    if ($method==='PUT' && $id) { Auth::requireUser(['administrator']); $data=row('SELECT user_id FROM students WHERE id=?',[$id]);if(!$data)Api::json(null,404,'Student not found.');$fields=[];$params=[];foreach(['student_number','department','level'] as $f){if(array_key_exists($f,$body)){$fields[]="$f=?";$params[]=$body[$f];}}if(isset($body['full_name'])){$db->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$body['full_name'],$data['user_id']]);}if(!$fields)Api::json(null,422,'No valid fields supplied.');$params[]=$id;$db->prepare('UPDATE students SET '.implode(',',$fields).' WHERE id=?')->execute($params);Api::json(row('SELECT s.*,u.full_name,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.id=?',[$id]),200,'Student updated successfully.'); }
    if ($method==='DELETE' && $id) { Auth::requireUser(['administrator']);$data=row('SELECT user_id FROM students WHERE id=?',[$id]);if(!$data)Api::json(null,404,'Student not found.');$db->prepare('UPDATE students SET is_active=0 WHERE id=?')->execute([$id]);$db->prepare('UPDATE users SET is_active=0 WHERE id=?')->execute([$data['user_id']]);Api::json(null,200,'Student deactivated successfully.'); }
}

if (($parts[0] ?? null)==='courses') { Auth::requireUser();$id=idPart($parts);if($method==='GET'){Api::json($id?[row('SELECT * FROM courses WHERE id=?',[$id])]:rows('SELECT * FROM courses ORDER BY id DESC'));}if($method==='POST'){Auth::requireUser(['administrator']);Api::requireFields($body,['course_code','course_name','credits']);if((int)$body['credits']<1||(int)$body['credits']>30)Api::json(null,422,'Credits must be between 1 and 30.');if(row('SELECT id FROM courses WHERE course_code=?',[$body['course_code']]))Api::json(null,409,'Course code already exists.');$db->prepare('INSERT INTO courses(course_code,course_name,description,credits) VALUES(?,?,?,?)')->execute([$body['course_code'],$body['course_name'],$body['description']??null,$body['credits']]);Api::json(row('SELECT * FROM courses WHERE id=?',[$db->lastInsertId()]),201,'Course created successfully.');}if($method==='PUT'&&$id){Auth::requireUser(['administrator']);$db->prepare('UPDATE courses SET course_name=COALESCE(?,course_name),description=COALESCE(?,description),credits=COALESCE(?,credits) WHERE id=?')->execute([$body['course_name']??null,$body['description']??null,$body['credits']??null,$id]);Api::json(row('SELECT * FROM courses WHERE id=?',[$id]),200,'Course updated successfully.');}if($method==='DELETE'&&$id){Auth::requireUser(['administrator']);try{$db->prepare('DELETE FROM courses WHERE id=?')->execute([$id]);Api::json(null,200,'Course deleted successfully.');}catch(PDOException){Api::json(null,409,'Course has enrolments and cannot be deleted.');}}}

if (($parts[0] ?? null)==='enrollments') { $user=Auth::requireUser();$id=idPart($parts);if($method==='GET'){ $sql='SELECT e.*,s.student_number,u.full_name,c.course_code,c.course_name FROM enrollments e JOIN students s ON s.id=e.student_id JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=e.course_id';$params=[];if($user['role']==='student'){$sql.=' WHERE s.user_id=?';$params[]=$user['id'];}$sql.=' ORDER BY e.id DESC';Api::json(rows($sql,$params));}if($method==='POST'){Auth::requireUser(['administrator','teacher']);Api::requireFields($body,['student_id','course_id']);try{$db->prepare('INSERT INTO enrollments(student_id,course_id) VALUES(?,?)')->execute([$body['student_id'],$body['course_id']]);Api::json(row('SELECT * FROM enrollments WHERE id=?',[$db->lastInsertId()]),201,'Enrollment created successfully.');}catch(PDOException $e){Api::json(null,str_contains($e->getMessage(),'Duplicate')?409:422,str_contains($e->getMessage(),'Duplicate')?'Student is already enrolled in this course.':'Invalid student or course.');}}}

if (($parts[0] ?? null) === 'grades') {
    $user = Auth::requireUser();
    $id = idPart($parts);

    if ($method === 'GET') {
        $sql = 'SELECT g.*,e.student_id,e.course_id,s.student_number,u.full_name,c.course_code,c.course_name FROM grades g JOIN enrollments e ON e.id=g.enrollment_id JOIN students s ON s.id=e.student_id JOIN users u ON u.id=s.user_id JOIN courses c ON c.id=e.course_id';
        $params = [];
        if ($user['role'] === 'student') { $sql .= ' WHERE s.user_id=?'; $params[] = $user['id']; }
        if ($id) { $sql .= ($params ? ' AND' : ' WHERE') . ' g.id=?'; $params[] = $id; }
        Api::json(rows($sql, $params));
    }

    if (in_array($method, ['POST', 'PUT'], true)) {
        Auth::requireUser(['administrator', 'teacher']);
        Api::requireFields($body, ['enrollment_id', 'score']);
        if (!is_numeric($body['score']) || (float)$body['score'] < 0 || (float)$body['score'] > 100) {
            Api::json(null, 422, 'Score must be between 0 and 100.');
        }

        if (!row('SELECT id FROM enrollments WHERE id=?', [$body['enrollment_id']])) {
            Api::json(null, 422, 'Enrollment not found. Create the enrollment before saving a grade.');
        }

        if ($method === 'POST') {
            $db->prepare('INSERT INTO grades(enrollment_id,score,remarks) VALUES(?,?,?) ON DUPLICATE KEY UPDATE score=VALUES(score),remarks=VALUES(remarks)')
                ->execute([$body['enrollment_id'], $body['score'], $body['remarks'] ?? null]);
            Api::json(row('SELECT * FROM grades WHERE enrollment_id=?', [$body['enrollment_id']]), 201, 'Grade saved successfully.');
        }

        if (!$id || !row('SELECT id FROM grades WHERE id=?', [$id])) Api::json(null, 404, 'Grade not found.');
        $db->prepare('UPDATE grades SET score=?,remarks=? WHERE id=?')->execute([$body['score'], $body['remarks'] ?? null, $id]);
        Api::json(row('SELECT * FROM grades WHERE id=?', [$id]), 200, 'Grade updated successfully.');
    }
}

Api::json(null,404,'Endpoint not found.');
