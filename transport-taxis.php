<?php
session_start();
function e($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
$conn=new mysqli('localhost','root','','smartcity');
if($conn->connect_error){http_response_code(500);die('تعذر الاتصال بقاعدة بيانات smartcity.');}
$conn->set_charset('utf8mb4');
$loggedIn=!empty($_SESSION['user_id']); $uid=$loggedIn?(int)$_SESSION['user_id']:0;
$userName=$_SESSION['user_name']??$_SESSION['name']??'';
$success=''; $error='';

/* مكاتب تجريبية للعرض؛ أرقام التواصل غير مضافة حتى لا نعرض أرقاماً غير مؤكدة. */
$offices=[
 ['مكتب جوال تكسي','نابلس','0568987000','نابلس'],
 ['مكتب تكسي البركة','نابلس','0599787878','نابلس'],
 ['شركة تكسي وسفريات الجزيرة','نابلس','0599767118','نابلس'],
 ['مكتب تكسي المدينه','نابلس','022989222','نابلس'],
 ['مكتب تكسي النجاح ','نابلس',' 092371622','نابلس'],
 ['مكتب تكسي نابلس','نابلس','092326111','نابلس']
];

$conn->query("CREATE TABLE IF NOT EXISTS taxi_requests (
 id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,office_name VARCHAR(150) NOT NULL,
 pickup_location VARCHAR(255) NOT NULL,destination VARCHAR(255) NOT NULL,
 passenger_phone VARCHAR(30) NOT NULL,passengers_count INT NOT NULL DEFAULT 1,
 notes TEXT NULL,request_number VARCHAR(40) NULL UNIQUE,
 request_status VARCHAR(30) NOT NULL DEFAULT 'جديد',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS sarafis_routes (
 id INT AUTO_INCREMENT PRIMARY KEY,city VARCHAR(100) NOT NULL,route_name VARCHAR(180) NOT NULL,
 start_point VARCHAR(180) NOT NULL,end_point VARCHAR(180) NOT NULL,
 fare DECIMAL(8,2) NOT NULL DEFAULT 3.00,estimated_minutes INT NOT NULL DEFAULT 15,
 route_note VARCHAR(255) NULL,is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS sarafis_bookings (
 id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,route_id INT NOT NULL,
 passenger_name VARCHAR(150) NOT NULL,passenger_phone VARCHAR(30) NOT NULL,
 seats_count INT NOT NULL DEFAULT 1,ticket_number VARCHAR(40) NULL UNIQUE,
 booking_status VARCHAR(30) NOT NULL DEFAULT 'محجوز',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$seed=$conn->query("SELECT COUNT(*) total FROM sarafis_routes");
if($seed && (int)$seed->fetch_assoc()['total']===0){
 $samples=[
 ['نابلس','رفيديا - وسط البلد','رفيديا','وسط البلد',4.5],
 ['نابلس','المخفية - وسط البلد','المخفية','وسط البلد',4.5],
 ['نابلس','شارع الجامعة - وسط البلد','شارع الجامعة','وسط البلد',4.5],
 ['نابلس','بيت وزن - وسط البلد','بيت وزن','وسط البلد',4.5],
 ['نابلس','مخيم عسكر - وسط البلد','مخيم عسكر','وسط البلد',4.5],
 ['نابلس','مخيم بلاطة - وسط البلد','مخيم بلاطة','وسط البلد',4.5],
 ['نابلس','التعاون - وسط البلد','منطقة التعاون','وسط البلد',4.5],
 ['نابلس','الأكاديمية - وسط البلد','الأكاديمية','وسط البلد',4.5]
 ];
 $ins=$conn->prepare("INSERT INTO sarafis_routes(city,route_name,start_point,end_point,fare,estimated_minutes,route_note) VALUES(?,?,?,?,?,?,'مسار وأجرة تجريبية للمشروع')");
 foreach($samples as $r){$ins->bind_param('ssssdi',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5]);$ins->execute();}
 $ins->close();
}

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['send_taxi_request'])){
 if(!$loggedIn){$error='يرجى تسجيل الدخول أولاً لإرسال طلب تكسي.';}
 else{
  $office=trim($_POST['office_name']??'أقرب مكتب');$pickup=trim($_POST['pickup_location']??'');
  $dest=trim($_POST['destination']??'');$phone=trim($_POST['passenger_phone']??'');
  $count=max(1,min(8,(int)($_POST['passengers_count']??1)));$notes=trim($_POST['notes']??'');
  if($pickup===''||$dest===''||$phone==='')$error='يرجى تعبئة مكان الانطلاق والوجهة ورقم الهاتف.';
  else{
   $s=$conn->prepare("INSERT INTO taxi_requests(user_id,office_name,pickup_location,destination,passenger_phone,passengers_count,notes) VALUES(?,?,?,?,?,?,?)");
   $s->bind_param('issssis',$uid,$office,$pickup,$dest,$phone,$count,$notes);
   if($s->execute()){$id=$s->insert_id;$num='TAXI-'.date('Y').'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT);$u=$conn->prepare("UPDATE taxi_requests SET request_number=? WHERE id=?");$u->bind_param('si',$num,$id);$u->execute();$u->close();header('Location: transport-taxis.php?taxi=sent#my-taxi');exit;}
   else $error='تعذر حفظ الطلب.';$s->close();
  }
 }
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['book_sarafis'])){
 if(!$loggedIn){$error='يرجى تسجيل الدخول أولاً لحجز مقعد.';}
 else{
  $rid=(int)($_POST['route_id']??0);$name=trim($_POST['passenger_name']??'');
  $phone=trim($_POST['sarafis_phone']??'');$seats=max(1,min(6,(int)($_POST['seats_count']??1)));
  $check=$conn->prepare("SELECT id FROM sarafis_routes WHERE id=? AND is_active=1");$check->bind_param('i',$rid);$check->execute();$valid=$check->get_result()->num_rows>0;$check->close();
  if(!$valid||$name===''||$phone==='')$error='اختاري الخط وأدخلي الاسم ورقم الهاتف.';
  else{$s=$conn->prepare("INSERT INTO sarafis_bookings(user_id,route_id,passenger_name,passenger_phone,seats_count) VALUES(?,?,?,?,?)");$s->bind_param('iissi',$uid,$rid,$name,$phone,$seats);
   if($s->execute()){$id=$s->insert_id;$ticket='SAR-'.date('Y').'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT);$u=$conn->prepare("UPDATE sarafis_bookings SET ticket_number=? WHERE id=?");$u->bind_param('si',$ticket,$id);$u->execute();$u->close();header('Location: transport-taxis.php?sarafis=sent#my-sarafis');exit;}
   else $error='تعذر حفظ الحجز.';$s->close();
  }
 }
}
if(($_GET['taxi']??'')==='sent')$success='تم تسجيل طلب التكسي. رقم الطلب الخاص بك ظاهر في طلباتي.';
if(($_GET['sarafis']??'')==='sent')$success='تم تسجيل حجز السرفيس وإصدار رقم تذكرة ثابت.';
$routes=[];$q=$conn->query("SELECT * FROM sarafis_routes WHERE city='نابلس' AND is_active=1 ORDER BY id");if($q)while($r=$q->fetch_assoc())$routes[]=$r;
$myTaxi=[];$mySarafis=[];
if($loggedIn){
 $s=$conn->prepare("SELECT * FROM taxi_requests WHERE user_id=? ORDER BY id DESC LIMIT 10");$s->bind_param('i',$uid);$s->execute();$rs=$s->get_result();while($r=$rs->fetch_assoc())$myTaxi[]=$r;$s->close();
 $s=$conn->prepare("SELECT b.*,r.route_name,r.fare FROM sarafis_bookings b JOIN sarafis_routes r ON r.id=b.route_id WHERE b.user_id=? ORDER BY b.id DESC LIMIT 10");$s->bind_param('i',$uid);$s->execute();$rs=$s->get_result();while($r=$rs->fetch_assoc())$mySarafis[]=$r;$s->close();
}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>التكاسي والسرافيس | المدينة الذكية</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/residential.css"><style>

:root{--bg:#f2f6fb;--surface:#ffffff;--surface-soft:#f7faff;--line:#e2eaf3;--navy:#17324f;--navy-2:#234867;--teal:#168c91;--teal-soft:#e5f7f5;--text:#203247;--muted:#6e7f92;--green:#16835e;--orange:#a96b13;--red:#bd4354;--shadow:0 8px 26px rgba(31,61,91,.07)}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:24px}body{background:var(--bg);color:var(--text);font-family:Tahoma,Arial,sans-serif}.main-content{margin-left:75px!important;width:auto!important;min-height:100vh;background:var(--bg)}.page{max-width:1400px;margin:auto;padding:28px 28px 48px}
.topbar{background:rgba(255,255,255,.94)!important;border-bottom:1px solid var(--line)!important;box-shadow:0 2px 12px #18344c08}.search-box input{background:#f5f8fc!important;border:1px solid var(--line)!important;border-radius:12px!important;color:var(--text)!important}.user-info strong{color:var(--navy)!important}.user-info small{color:var(--muted)!important}
.hero{position:relative;overflow:hidden;padding:38px 40px;border:0;border-radius:25px;background:linear-gradient(115deg,#17324f 0%,#214d68 62%,#168c91 125%);box-shadow:0 16px 36px rgba(23,50,79,.15);margin-bottom:30px;color:#fff}.hero:before{content:"";position:absolute;width:320px;height:320px;border:1px solid #ffffff1b;border-radius:50%;left:-90px;top:-165px;box-shadow:0 0 0 28px #ffffff08,0 0 0 58px #ffffff06}.hero:after{content:'\f207';font-family:'Font Awesome 6 Free';font-weight:900;position:absolute;left:42px;bottom:-35px;font-size:150px;color:#ffffff0b;pointer-events:none}.eyebrow{display:inline-flex;align-items:center;gap:8px;color:#9cebe4;font-weight:800;font-size:13px;letter-spacing:.2px}.hero h1{position:relative;z-index:1;font-size:clamp(28px,3vw,40px);line-height:1.45;margin:14px 0 9px;color:#fff}.hero p{position:relative;z-index:1;color:#e0edf5;line-height:2;max-width:760px;margin:0;font-size:14px}.actions,.tools{display:flex;gap:10px;flex-wrap:wrap;margin-top:23px;position:relative;z-index:1}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;text-decoration:none;border:1px solid transparent;border-radius:11px;padding:11px 16px;font:inherit;font-size:13px;font-weight:800;cursor:pointer;transition:transform .18s,background .18s,box-shadow .18s}.btn:hover{transform:translateY(-1px)}.primary{background:#a9eee6;color:#143c4d;box-shadow:0 4px 12px #082b3b22}.primary:hover{background:#c1f5ef}.secondary{background:#fff;color:#29445d;border-color:#dfe8f1}.secondary:hover{background:#f1f7fb;border-color:#b8d4e1}.hero .secondary{background:#ffffff12;color:#fff;border-color:#ffffff3a}.hero .secondary:hover{background:#ffffff20}
.head{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:34px 0 16px}.head>div{min-width:0}.head h2{margin:0 0 7px;font-size:22px;line-height:1.5;color:var(--navy);font-weight:800}.head p{margin:0;color:var(--muted);font-size:13px;line-height:1.9}.badge{display:inline-flex;align-items:center;gap:7px;white-space:nowrap;background:var(--teal-soft);color:#187b7e;border:1px solid #c8eeea;padding:8px 12px;border-radius:30px;font-size:12px;font-weight:800}
.tools{margin:0 0 15px;padding:13px;background:#eaf0f7;border:1px solid #e2eaf3;border-radius:15px}.tools input,.tools select,.field input,.field select,.field textarea{background:#fff;border:1px solid #d9e3ed;border-radius:10px;padding:12px 13px;color:var(--text);font:inherit;min-width:0;outline:none;transition:border-color .18s,box-shadow .18s}.tools input:focus,.tools select:focus,.field input:focus,.field select:focus,.field textarea:focus{border-color:#63bdb9;box-shadow:0 0 0 3px #168c9118}.tools input{flex:1;min-width:220px}.tools select{min-width:190px}.companies{display:grid;grid-template-columns:1fr;gap:12px}.company{display:flex;align-items:center;gap:17px;background:var(--surface);border:1px solid var(--line);border-radius:17px;padding:18px 20px;box-shadow:0 3px 12px #203d5905;transition:border-color .2s,box-shadow .2s,transform .2s}.company:hover{border-color:#b6dcd9;box-shadow:var(--shadow);transform:translateY(-2px)}.company-icon{width:58px;height:58px;flex:0 0 58px;border-radius:17px;display:grid;place-items:center;background:linear-gradient(145deg,#e6f8f6,#edf5fb);color:var(--teal);font-size:24px}.company-info{flex:1;min-width:0}.company h3{margin:0 0 10px;font-size:16px;line-height:1.7;color:var(--navy)}.meta{display:flex;gap:7px 18px;flex-wrap:wrap;color:var(--muted);font-size:12px;line-height:1.9}.meta span{display:inline-flex;align-items:flex-start;gap:7px}.meta i{color:var(--teal);margin-top:4px}.company-actions{display:flex;gap:8px;flex-wrap:wrap}.company-actions .btn{font-size:12px;white-space:nowrap;padding:10px 13px}.note{font-size:12px;color:var(--muted);line-height:2}.companies+.note{margin-top:13px;padding:0 3px}
.panel,.trip{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:21px;box-shadow:0 4px 16px #203d5905}.trips{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.trip{padding:20px;transition:box-shadow .2s,border-color .2s}.trip:hover{border-color:#c3dedf;box-shadow:var(--shadow)}.trip h3{margin:0 0 8px;color:var(--navy);font-size:17px}.route{display:flex;align-items:center;gap:14px;margin:17px 0;padding:16px;border-radius:13px;background:linear-gradient(100deg,#f0f8fb,#eef8f6);border:1px solid #e4f0f1}.route>div{flex:1;min-width:0}.route small,.detail small{display:block;color:var(--muted);font-size:11px;margin-bottom:6px}.route strong{color:var(--navy);font-size:14px;overflow-wrap:anywhere}.route i{color:var(--teal);background:#fff;border:1px solid #d9eeeb;border-radius:50%;padding:9px}.details{display:grid;grid-template-columns:1fr 1fr;gap:10px}.detail{padding:12px;background:#f8fafc;border:1px solid #e9eff5;border-radius:11px}.detail strong{font-size:13px;color:#29445d}.trip .btn{width:100%;margin-top:15px}.empty{text-align:center;padding:34px 22px;border:1px dashed #cbd9e6;border-radius:17px;background:#fbfdff;color:var(--muted);line-height:2}.empty i{display:block;color:var(--teal);font-size:30px;margin-bottom:12px}.notice{padding:14px 17px;border-radius:13px;margin:16px 0;font-size:13px;line-height:1.9}.ok{background:#eaf8f1;border:1px solid #bfe7d4;color:#21694d}.bad{background:#fff0f1;border:1px solid #f0c6cc;color:#963b49}.warn{background:#fff8e9;border:1px solid #f1dfb3;color:#8d641c}.booking-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.field{display:flex;flex-direction:column;gap:8px}.field label{font-size:12px;color:#40566d;font-weight:700}.field.full{grid-column:1/-1}.field textarea{min-height:90px;resize:vertical}.panel h3{color:var(--navy)}.panel .note{margin-top:13px}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:580px}th,td{text-align:right;padding:13px 10px;border-bottom:1px solid var(--line);font-size:12px}th{color:var(--navy);background:#f5f8fb;font-weight:800}td{color:#40566d}tbody tr:hover{background:#f8fbfd}.pending{color:var(--orange);font-weight:700}.approved{color:var(--green);font-weight:700}.rejected,.cancelled{color:var(--red);font-weight:700}.footer{text-align:center;color:#8493a3;font-size:11px;margin-top:28px;line-height:2;padding:15px 0;border-top:1px solid var(--line)}
@media(max-width:1000px){.trips,.booking-grid{grid-template-columns:1fr}.page{padding:22px}}
@media(max-width:768px){.main-content{margin-left:0!important}.page{padding:14px}.hero{padding:25px 22px}.hero:after{font-size:105px;left:14px}.company{align-items:flex-start;flex-wrap:wrap;padding:15px}.company-actions{width:100%;padding-right:74px}.company-actions .btn{flex:1}.head{align-items:flex-start}.badge{font-size:11px}}
@media(max-width:560px){.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.company{gap:11px}.company-icon{width:48px;height:48px;flex-basis:48px;border-radius:14px;font-size:21px}.company h3{font-size:14px}.company-actions{padding-right:0}.tools input,.tools select{width:100%;min-width:100%}.trips{grid-template-columns:1fr}.head{flex-direction:column}.route{gap:8px;padding:12px}.route strong{font-size:12px}}

/* ===== إعادة تصميم أوضح: هوية خضراء هادئة وبطاقات أنظف ===== */
:root{--bg:#f5f7f2;--surface:#fff;--surface-soft:#fbfcf8;--line:#e2e8df;--navy:#193b35;--navy-2:#28564d;--teal:#268779;--teal-soft:#e5f4ee;--text:#263b35;--muted:#72827a;--green:#1e805c;--orange:#a96b13;--red:#bd4354;--shadow:0 12px 32px rgba(26,61,49,.09)}
body,.main-content{background:#f5f7f2!important;color:var(--text)!important}
.topbar{background:#ffffff!important;border-bottom:1px solid #e4e9e1!important;box-shadow:0 4px 18px rgba(29,58,48,.045)!important}
.page{max-width:1320px;padding-top:30px}
.hero{padding:46px 44px 40px!important;border-radius:28px!important;background:linear-gradient(115deg,#173b35 0%,#24675a 57%,#3d9a84 100%)!important;box-shadow:0 20px 45px rgba(24,73,60,.19)!important;margin-bottom:36px!important}
.hero:before{width:380px;height:380px;left:-90px;top:-210px;border-color:#ffffff20;box-shadow:0 0 0 35px #ffffff09,0 0 0 72px #ffffff06,0 0 0 110px #ffffff04}
.hero:after{font-size:180px!important;left:45px!important;bottom:-48px!important;color:#ffffff12!important}
.hero h1{font-size:clamp(31px,3.5vw,45px)!important;letter-spacing:-.5px;margin-top:18px!important}
.hero p{font-size:15px!important;max-width:690px!important;color:#e4f3ec!important}
.eyebrow{background:#ffffff13;border:1px solid #ffffff28;border-radius:30px;padding:8px 13px;color:#c6f2e2!important}
.actions{margin-top:26px!important;gap:11px!important}
.primary{background:#d0f1df!important;color:#19463b!important;border-color:#d0f1df!important}.primary:hover{background:#e3f8eb!important}
.hero .secondary{background:#ffffff10!important;border-color:#ffffff3b!important;color:#fff!important}.hero .secondary:hover{background:#ffffff20!important}
.head{margin-top:40px!important;margin-bottom:18px!important}
.head h2{font-size:23px!important;color:#193b35!important}
.head h2:before{content:"";display:inline-block;width:5px;height:23px;border-radius:5px;background:#329681;margin-left:11px;vertical-align:-5px}
.head p{font-size:13px!important;color:#75847b!important}
.badge{background:#e5f4ec!important;color:#267560!important;border-color:#cde7d9!important}
.tools{background:#fff!important;border:1px solid #e2e8df!important;padding:12px!important;border-radius:16px!important;box-shadow:0 5px 18px rgba(26,61,49,.035)!important;margin-bottom:18px!important}
.tools input,.tools select{background:#f8faf7!important;border-color:#e1e8e0!important;border-radius:12px!important;padding:13px 15px!important}
.company{position:relative;background:#fff!important;border:1px solid #e3e9e1!important;border-radius:19px!important;padding:19px 22px!important;box-shadow:0 5px 17px rgba(26,61,49,.035)!important;gap:18px!important;overflow:hidden}
.company:before{content:"";position:absolute;right:0;top:15px;bottom:15px;width:4px;border-radius:5px 0 0 5px;background:linear-gradient(180deg,#3da58e,#b8e4d0)}
.company:hover{border-color:#b6d9ca!important;box-shadow:0 14px 30px rgba(26,91,71,.09)!important;transform:translateY(-2px)!important}
.company-icon{width:62px!important;height:62px!important;flex-basis:62px!important;border-radius:18px!important;background:linear-gradient(145deg,#e4f5ed,#f0f7f1)!important;color:#2d8a75!important;font-size:25px!important}
.company h3{font-size:17px!important;color:#193b35!important;margin-bottom:8px!important}
.meta{font-size:12px!important;color:#718078!important;gap:6px 19px!important}
.meta i{color:#348c79!important}
.company-actions .btn{border-radius:10px!important;padding:10px 14px!important}
.company-actions .secondary{background:#f8faf7!important;color:#31594d!important;border-color:#e0e9e1!important}
.company-actions .secondary:hover{background:#e9f5ed!important;border-color:#b9dfcb!important}
.note{color:#78867d!important}
.panel,.trip{border:1px solid #e2e9e1!important;border-radius:20px!important;box-shadow:0 7px 22px rgba(26,61,49,.045)!important}
.trip{padding:22px!important}.trip h3{color:#193b35!important}.route{background:linear-gradient(110deg,#f1f7ef,#eaf6f0)!important;border-color:#deebe0!important}.route i{color:#2f8b76!important;border-color:#d4e8dc!important}.detail{background:#f9fbf8!important;border-color:#e7ede5!important}.detail strong{color:#31584c!important}
.empty{background:#fff!important;border-color:#d5e3d8!important;border-radius:20px!important}.empty i{color:#329681!important}
.notice.ok{background:#edf8f0!important;border-color:#c9e8d2!important;color:#276b4b!important}.notice.bad{background:#fff1f1!important}.notice.warn{background:#fff8e9!important}
.field input,.field select,.field textarea{border-color:#dce6dc!important;background:#fbfcfa!important;border-radius:11px!important}.field input:focus,.field select:focus,.field textarea:focus{border-color:#5bb29a!important;box-shadow:0 0 0 3px #32968118!important}
th{background:#f1f7f0!important;color:#214b40!important}tbody tr:hover{background:#f5faf5!important}
.footer{color:#87948b!important;border-color:#e1e8df!important}
@media(max-width:768px){.hero{padding:29px 23px!important;border-radius:22px!important}.hero h1{font-size:29px!important}.company{padding:16px 17px!important}.company:before{top:12px;bottom:12px}}


/* واجهة مختصرة: عرض قسم واحد فقط بدل صفحة طويلة */
.bus-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:0 0 24px}
.bus-tab{display:flex;align-items:center;gap:12px;text-align:right;padding:15px 17px;background:#fff;border:1px solid var(--line);border-radius:15px;color:var(--navy);cursor:pointer;font:inherit;box-shadow:0 3px 12px #203d5905;transition:.18s}
.bus-tab>i{width:42px;height:42px;display:grid;place-items:center;flex:0 0 42px;border-radius:12px;background:#e5f7f5;color:var(--teal);font-size:18px}
.bus-tab span{font-weight:800;font-size:14px;display:block}.bus-tab small{display:block;color:var(--muted);font-size:11px;margin-top:4px}.bus-tab.active{border-color:#79c8c2;background:#f0fbf9;box-shadow:0 5px 18px #168c9112}.bus-tab.active>i{background:var(--teal);color:white}
.page section[data-tab-section]{display:none}.page section[data-tab-section].tab-visible{display:block;animation:tabIn .18s ease}
@keyframes tabIn{from{opacity:.65;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}
.company{padding:13px 16px;gap:13px;border-radius:13px}.company-icon{width:45px;height:45px;flex-basis:45px;border-radius:12px;font-size:19px}.company h3{font-size:14px;margin-bottom:5px}.meta{font-size:11px;gap:3px 13px}.company-actions .btn{padding:8px 10px}.head{margin:18px 0 12px}.hero{margin-bottom:20px;padding:28px 32px}.hero h1{font-size:clamp(25px,2.7vw,35px)}.hero p{line-height:1.8}.tools{margin-bottom:11px;padding:10px}.companies{gap:8px}.tools input,.tools select{padding:10px 12px}
@media(max-width:760px){.bus-tabs{gap:7px}.bus-tab{padding:11px 8px;gap:6px;flex-direction:column;text-align:center}.bus-tab>i{width:35px;height:35px;flex-basis:35px}.bus-tab span{font-size:12px}.bus-tab small{font-size:10px}.company{flex-wrap:wrap}.company-actions{width:100%;padding-right:58px}}


/* Dark navy theme restored to match the original Smart City design */
:root{--bg:#091323;--surface:#111f33;--surface-soft:#14243a;--line:rgba(255,255,255,.09);--navy:#f0f6ff;--navy-2:#d8e9fb;--teal:#35d9ff;--teal-soft:rgba(53,217,255,.12);--text:#f4f8ff;--muted:#a9b7cb;--green:#55e6a5;--orange:#ffc56b;--red:#ff7f91;--shadow:0 10px 28px rgba(0,0,0,.18)}
html,body,.main-content{background:var(--bg)!important;color:var(--text)!important}
.topbar{background:#0d1a2c!important;border-bottom:1px solid var(--line)!important;box-shadow:0 4px 18px rgba(0,0,0,.12)!important}
.search-box input,.tools input,.tools select,.field input,.field select,.field textarea{background:#091525!important;border:1px solid #2b3a50!important;color:#f6f9ff!important}
.search-box input::placeholder,.tools input::placeholder,.field input::placeholder,.field textarea::placeholder{color:#8497af!important}
.user-info strong,.head h2,.company h3,.trip h3,.panel h3{color:#f0f6ff!important}
.user-info small,.head p,.note,.meta,.route small,.detail small{color:var(--muted)!important}
.hero{background:radial-gradient(circle at 12% 15%,rgba(53,217,255,.18),transparent 34%),linear-gradient(125deg,#17314d,#0e192b 72%)!important;box-shadow:0 16px 36px rgba(0,0,0,.2)!important}
.eyebrow{color:#79e7ff!important}
.primary{background:var(--teal)!important;color:#071321!important;border-color:var(--teal)!important;box-shadow:none!important}
.primary:hover{background:#7be7ff!important}
.secondary{background:#ffffff08!important;color:#eaf6ff!important;border-color:#ffffff1c!important}
.secondary:hover{background:#ffffff12!important;border-color:#35d9ff70!important}
.badge{background:#35d9ff12!important;color:#bcefff!important;border-color:#35d9ff30!important}
.tools{background:#0e1b2e!important;border-color:var(--line)!important;box-shadow:none!important}
.company,.panel,.trip{background:linear-gradient(145deg,#14243a,#0f1b2e)!important;border-color:var(--line)!important;box-shadow:0 4px 16px rgba(0,0,0,.12)!important}
.company:hover,.trip:hover{border-color:#35d9ff65!important;box-shadow:var(--shadow)!important}
.company:before{background:linear-gradient(180deg,#35d9ff,#55e6a5)!important}
.company-icon{background:linear-gradient(145deg,#12364a,#173047)!important;color:var(--teal)!important}
.meta i{color:var(--teal)!important}
.route{background:linear-gradient(100deg,#0b192b,#10283a)!important;border-color:var(--line)!important}
.route strong,.detail strong{color:#eaf6ff!important}
.route i{background:#11283b!important;color:var(--teal)!important;border-color:#ffffff18!important}
.detail{background:#0b192b!important;border-color:var(--line)!important}
.empty{background:#0e1b2e!important;border-color:#33445d!important;color:var(--muted)!important}
.empty i{color:var(--teal)!important}
.notice.ok{background:#0c392e!important;border-color:#19795c!important;color:#b8ffe6!important}
.notice.bad{background:#3b1c25!important;border-color:#8e3547!important;color:#ffd6dc!important}
.notice.warn{background:rgba(255,197,107,.07)!important;border-color:rgba(255,197,107,.25)!important;color:#f5ddb2!important}
.field label{color:#dce8f6!important}
th{background:#14243a!important;color:#bfefff!important}td{color:#e6edf7!important}tbody tr:hover{background:#ffffff08!important}
.bus-tabs{background:#0e1b2e!important;border-color:var(--line)!important;box-shadow:none!important}
.bus-tab{background:transparent!important;color:#b8c8dc!important}
.bus-tab small{color:#8fa2ba!important}
.bus-tab.active{background:#35d9ff12!important;border-color:#35d9ff65!important;color:#eafaff!important}
.bus-tab.active i{color:var(--teal)!important}

.footer{color:#8192aa!important;border-color:var(--line)!important}
@media(max-width:768px){.topbar{background:#0d1a2c!important}}


.page{max-width:1050px;margin:0 auto;padding:28px 22px 50px}
.main-content{margin:0!important;width:100%!important;min-height:100vh;background:var(--bg)}
.page-title{font-size:27px;color:#f0f6ff;margin:0 0 22px;padding-bottom:14px;border-bottom:1px solid var(--line)}
.head{margin:22px 0 14px}
#booking,#my-bookings{margin-top:28px;scroll-margin-top:20px}
.booking-grid{grid-template-columns:1fr}
.booking-grid>.panel:nth-child(2){display:none}
@media(max-width:650px){.page{padding:18px 12px 35px}.company{align-items:flex-start;flex-wrap:wrap}.company-actions{width:100%;padding-right:58px}.company-actions .btn{flex:1}}

.route-toggle{padding:8px 11px!important;font-size:11px!important;border:1px solid #35d9ff55!important;background:#35d9ff12!important;color:#dffaff!important;border-radius:9px!important}
.company-routes{display:none;flex:0 0 auto;width:min(100%,390px);max-width:390px;box-sizing:border-box;padding:8px 11px;margin:10px 0 0 auto;border:1px solid #35d9ff35;background:#0c1b2e;border-radius:10px;align-self:flex-start}
.company-routes.open{display:block}.route-option{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid #ffffff12}.route-option:last-child{border-bottom:0}.route-option strong{display:block;color:#f0f6ff;font-size:12px}.route-option small{display:none}.route-option .btn{font-size:10px;padding:7px 9px;white-space:nowrap}
.ticket-code{display:inline-block;direction:ltr;font-weight:900;letter-spacing:1px;color:#35d9ff;background:#10283a;border:1px dashed #35d9ff88;border-radius:8px;padding:7px 10px;white-space:nowrap}
@media(max-width:650px){.route-option{align-items:center;flex-direction:row}.company-routes{margin-right:0;width:100%;max-width:390px}}

.page-title{font-size:27px;color:#f0f6ff;margin:0 0 22px;padding-bottom:14px;border-bottom:1px solid var(--line)}
.company-routes{display:none;flex:0 0 100%;width:min(100%,420px);max-width:420px;box-sizing:border-box;padding:8px 11px;margin:8px 0 0 auto;border:1px solid #35d9ff35;background:#0c1b2e;border-radius:10px}
.company-routes.open{display:block}
.route-option{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid #ffffff12}
.route-option:last-child{border-bottom:0}
.route-option strong{display:block;color:#f0f6ff;font-size:12px}
.route-option .btn{font-size:10px;padding:7px 9px;white-space:nowrap}
.company{flex-wrap:wrap}
.company-info{flex:1}
.company-actions{margin-right:auto}
.company-actions .btn{font-size:12px}
@media(max-width:650px){.company-actions{width:100%;padding-right:0}.company-routes{width:100%;max-width:100%}.route-option{flex-direction:row}}
</style></head><body><main class="main-content"><div class="page">
<h1 class="page-title">التكاسي والسرافيس</h1>
<?php if($success):?><div class="notice ok"><i class="fa-solid fa-circle-check"></i> <?=e($success)?></div><?php endif;?>
<?php if($error):?><div class="notice bad"><i class="fa-solid fa-triangle-exclamation"></i> <?=e($error)?></div><?php endif;?>

<section id="offices">
 <div class="head"><div><h2>مكاتب التكاسي</h2><p>اختاري المكتب واطلبي تكسي إلى وجهتك.</p></div><span class="badge"><?=count($offices)?> مكاتب</span></div>
 <div class="tools"><input type="search" id="officeSearch" placeholder="ابحثي باسم المكتب أو المدينة"><select id="officeCity"><option value="">كل المدن</option><?php foreach(array_unique(array_column($offices,1)) as $city):?><option><?=e($city)?></option><?php endforeach;?></select></div>
 <div class="companies" id="officeList">
 <?php foreach($offices as $o):?><article class="company office-card" data-text="<?=e(mb_strtolower(implode(' ',$o),'UTF-8'))?>" data-city="<?=e($o[1])?>">
  <div class="company-icon"><i class="fa-solid fa-taxi"></i></div><div class="company-info"><h3><?=e($o[0])?></h3><div class="meta"><span><i class="fa-solid fa-location-dot"></i> <?=e($o[1])?></span><span><i class="fa-solid fa-phone"></i> <?=e($o[2])?></span></div></div>
  <div class="company-actions"><button type="button" class="btn primary request-office" data-office="<?=e($o[0])?>"><i class="fa-solid fa-car"></i> طلب تكسي</button></div>
 </article><?php endforeach;?>
 </div>
</section>

<section id="taxi-form">
 <div class="head"><div><h2>معلومات طلب التكسي</h2><p>أدخلي موقعك والوجهة لإرسال الطلب.</p></div></div>
 <div class="panel"><form method="post" action="transport-taxis.php#taxi-form"><input type="hidden" name="send_taxi_request" value="1">
  <div class="form-grid">
   <div class="field"><label>مكتب التكسي</label><select name="office_name" id="office_name"><?php foreach($offices as $o):?><option value="<?=e($o[0])?>"><?=e($o[0])?> — <?=e($o[1])?></option><?php endforeach;?><option value="أقرب مكتب متاح">أقرب مكتب متاح</option></select></div>
   <div class="field"><label>رقم هاتف المواطن</label><input name="passenger_phone" type="tel" placeholder="" required></div>
   <div class="field"><label>مكان الانطلاق</label><input name="pickup_location" placeholder="" required></div>
   <div class="field"><label>الوجهة المطلوبة</label><input name="destination" placeholder="" required></div>
   <div class="field"><label>عدد الركاب</label><select name="passengers_count"><?php for($i=1;$i<=8;$i++):?><option value="<?=$i?>"><?=$i?></option><?php endfor;?></select></div>
   <div class="field"><label>ملاحظات (اختياري)</label><input name="notes" placeholder=""></div>
   <div class="field full"><button class="btn primary" type="submit"><i class="fa-solid fa-paper-plane"></i> إرسال طلب التكسي</button></div>
  </div>
 </form></div>
</section>

<section id="sarafis">
 <div class="head"><div><h2>خطوط السرافيس الداخلية – نابلس</h2><p>خطوط داخل لمدينة .</p></div><span class="badge"><?=count($routes)?> خطوط</span></div>
 <div class="tools"><input type="search" id="routeSearch" placeholder="ابحثي عن منطقة أو خط"><select id="routeCity"><option value="نابلس">نابلس</option></select></div>
 <div class="companies" id="routeList">
 <?php foreach($routes as $r):?><article class="company route-card" data-text="<?=e(mb_strtolower($r['route_name'].' '.$r['start_point'].' '.$r['end_point'],'UTF-8'))?>">
  <div class="company-icon"><i class="fa-solid fa-van-shuttle"></i></div><div class="company-info"><h3><?=e($r['route_name'])?></h3><div class="meta"><span><i class="fa-solid fa-location-dot"></i> من: <?=e($r['start_point'])?></span><span><i class="fa-solid fa-flag-checkered"></i> إلى: <?=e($r['end_point'])?></span><span><i class="fa-solid fa-coins"></i> الأجرة  <?=number_format((float)$r['fare'],2)?> شيكل</span></div></div>
  <div class="company-actions"><button type="button" class="btn secondary route-toggle"><i class="fa-solid fa-route"></i> تفاصيل الخط</button></div>
  <div class="company-routes"><div class="route-option"><div><strong><?=e($r['start_point'].' ← '.$r['end_point'])?></strong></div><button type="button" class="btn primary choose-route" data-route="<?= (int)$r['id']?>"><i class="fa-solid fa-ticket"></i> اختيار هذا الخط</button></div><p class="note">مدة تقريبية: <?= (int)$r['estimated_minutes']?> دقيقة — بيانات تجريبية للمشروع.</p></div>
 </article><?php endforeach;?>
 </div>
</section>

<section id="sarafis-booking">
 <div class="head"><div><h2>معلومات حجز السرفيس</h2><p>اختاري الخط ثم أدخلي بيانات الحجز.</p></div></div>
 <div class="panel"><form method="post" action="transport-taxis.php#sarafis-booking"><input type="hidden" name="book_sarafis" value="1"><div class="form-grid">
  <div class="field full"><label>الخط المختار</label><select name="route_id" id="route_id" required><option value="">اختاري خط السرفيس</option><?php foreach($routes as $r):?><option value="<?= (int)$r['id']?>"><?=e($r['route_name'])?> — <?=number_format((float)$r['fare'],2)?> شيكل</option><?php endforeach;?></select></div>
  <div class="field"><label>اسم المواطن</label><input name="passenger_name" value="<?=e($userName)?>" required></div><div class="field"><label>رقم الهاتف</label><input name="sarafis_phone" type="tel" required></div>
  <div class="field"><label>عدد المقاعد</label><select name="seats_count"><?php for($i=1;$i<=6;$i++):?><option value="<?=$i?>"><?=$i?></option><?php endfor;?></select></div>
  <div class="field full"><button class="btn primary" type="submit"><i class="fa-solid fa-ticket"></i> تأكيد الحجز وإصدار التذكرة</button></div>
 </div></form><p class="note">بعد الحجز يصدر رقم تذكرة ثابت وفريد مرتبط بالحجز في قاعدة البيانات.</p></div>
</section>

<section id="my-taxi">
 <div class="head"><div><h2>طلباتي للتكاسي</h2><p>طلبات التكسي المرتبطة بحسابك.</p></div></div>
 <?php if(!$loggedIn):?><div class="empty"><i class="fa-solid fa-user-lock"></i> سجّلي الدخول لمشاهدة طلباتك.</div><?php elseif(!$myTaxi):?><div class="empty"><i class="fa-solid fa-taxi"></i> لا توجد طلبات حتى الآن.</div><?php else:?><div class="panel table-wrap"><table><thead><tr><th>رقم الطلب</th><th>المكتب</th><th>من</th><th>إلى</th><th>الحالة</th></tr></thead><tbody><?php foreach($myTaxi as $r):?><tr><td><?=e($r['request_number'])?></td><td><?=e($r['office_name'])?></td><td><?=e($r['pickup_location'])?></td><td><?=e($r['destination'])?></td><td><?=e($r['request_status'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
</section>

<section id="my-sarafis">
 <div class="head"><div><h2>تذاكر السرافيس الخاصة بي</h2><p>تذاكرك المحفوظة في النظام.</p></div></div>
 <?php if(!$loggedIn):?><div class="empty"><i class="fa-solid fa-user-lock"></i> سجّلي الدخول لمشاهدة تذاكرك.</div><?php elseif(!$mySarafis):?><div class="empty"><i class="fa-solid fa-ticket"></i> لا توجد حجوزات سرافيس حتى الآن.</div><?php else:?><div class="panel table-wrap"><table><thead><tr><th>رقم التذكرة</th><th>الخط</th><th>الاسم</th><th>المقاعد</th><th>الأجرة</th><th>الحالة</th></tr></thead><tbody><?php foreach($mySarafis as $b):?><tr><td><span class="ticket-code"><?=e($b['ticket_number'])?></span></td><td><?=e($b['route_name'])?></td><td><?=e($b['passenger_name'])?></td><td><?= (int)$b['seats_count']?></td><td><?=number_format((float)$b['fare'],2)?> شيكل</td><td><?=e($b['booking_status'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
</section>
<div class="footer">.</div>
</div></main>
<script>
const officeSearch=document.getElementById('officeSearch'),officeCity=document.getElementById('officeCity');
function filterOffices(){const q=(officeSearch.value||'').toLocaleLowerCase('ar'),c=officeCity.value;document.querySelectorAll('.office-card').forEach(x=>x.style.display=((x.dataset.text||'').includes(q)&&(!c||x.dataset.city===c))?'flex':'none');}
officeSearch.addEventListener('input',filterOffices);officeCity.addEventListener('change',filterOffices);
document.querySelectorAll('.request-office').forEach(b=>b.addEventListener('click',()=>{document.getElementById('office_name').value=b.dataset.office;document.getElementById('taxi-form').scrollIntoView({behavior:'smooth'});}));
const routeSearch=document.getElementById('routeSearch');routeSearch.addEventListener('input',()=>{const q=routeSearch.value.toLocaleLowerCase('ar');document.querySelectorAll('.route-card').forEach(x=>x.style.display=(x.dataset.text||'').includes(q)?'flex':'none');});
document.querySelectorAll('.route-toggle').forEach(b=>b.addEventListener('click',()=>{const box=b.closest('.route-card').querySelector('.company-routes');const open=box.classList.toggle('open');b.innerHTML=open?'<i class="fa-solid fa-chevron-up"></i> إخفاء التفاصيل':'<i class="fa-solid fa-route"></i> تفاصيل الخط';}));
document.querySelectorAll('.choose-route').forEach(b=>b.addEventListener('click',()=>{document.getElementById('route_id').value=b.dataset.route;document.getElementById('sarafis-booking').scrollIntoView({behavior:'smooth'});}));
</script></body></html><?php $conn->close(); ?>
