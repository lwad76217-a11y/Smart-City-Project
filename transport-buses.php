<?php
session_start();
function e($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
$conn=new mysqli('localhost','root','','smartcity');
if($conn->connect_error){http_response_code(500);die('تعذر الاتصال بقاعدة بيانات smartcity. تأكدي أن XAMPP يعمل.');}
$conn->set_charset('utf8mb4');
$loggedIn=!empty($_SESSION['user_id']); $uid=$loggedIn?(int)$_SESSION['user_id']:0;
$userName=$_SESSION['user_name']??$_SESSION['name']??'زائر'; $role=$_SESSION['role']??($loggedIn?'مواطن':'زائر');
$success='';$error='';
$companies=[
['شركة عبد الرحيم التميمي للتجارة والنقل','نابلس','09-2370217','شارع فيصل، مقابل مسجد الحاج نمر النابلسي، نابلس'],
['شركة نقليات علار الوطنية','طولكرم','09-2675540','ساحة محطة الباصات، وسط البلد، طولكرم'],
['شركة باصات أبو علي','طولكرم','09-2681666','شارع نابلس، المنطقة الشرقية، طولكرم'],
['شركة باصات قلقيلية','قلقيلية','0599-996718','شارع السبع، قلقيلية'],
['شركة مواصلات سلفيت','سلفيت','09-2519051','طريق البلدية، شارع مجمع السيارات، سلفيت'],
['شركة نتشة وادعيس للباصات','الخليل','02-2291255','شارع العادل، وسط الخليل'],
['شركة باصات عناتا - القدس','القدس','02-5811288','شارع ضاحية السلام، عناتا'],
['شركة باصات دير دبوان','رام الله والبيرة','','دير دبوان، محافظة رام الله والبيرة'],
['شركة باصات بيت لحم','بيت لحم','','بيت لحم، الضفة الغربية'],
['شركة باصات جنين','جنين','','جنين، الضفة الغربية']
];
/* ينشئ جدول الحجوزات فقط إن لم يكن موجوداً؛ لا يغير الجداول القديمة. */
$conn->query("CREATE TABLE IF NOT EXISTS bus_bookings (id INT AUTO_INCREMENT PRIMARY KEY, trip_id INT NOT NULL, user_id INT NULL, passenger_name VARCHAR(150) NOT NULL, passenger_phone VARCHAR(30) NOT NULL, seats_count INT NOT NULL DEFAULT 1, notes VARCHAR(500) NULL, booking_status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_bus_booking_trip(trip_id), INDEX idx_bus_booking_user(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if($conn->error)$error='تعذر تجهيز جدول الحجوزات: '.$conn->error;
// رقم تذكرة ثابت وفريد لكل حجز (يُشتق من رقم الحجز في قاعدة البيانات، وليس عشوائياً).
$cols=$conn->query("SHOW COLUMNS FROM bus_bookings LIKE 'ticket_number'");
if($cols && !$cols->num_rows){$conn->query("ALTER TABLE bus_bookings ADD ticket_number VARCHAR(30) NULL");}
$conn->query("UPDATE bus_bookings SET ticket_number=CONCAT('BUS-',YEAR(created_at),'-',LPAD(id,6,'0')) WHERE ticket_number IS NULL OR ticket_number=''");
// رحلات تجريبية للمشروع فقط، تُضاف مرة واحدة لكل شركة إذا لم تكن لها رحلات مسجلة.
$demoRoutes=[
 ['شركة عبد الرحيم التميمي للتجارة والنقل','نابلس',[['رام الله','08:00'],['جنين','13:30']]],
 ['شركة نقليات علار الوطنية','طولكرم',[['نابلس','07:30'],['رام الله','12:00']]],
 ['شركة باصات أبو علي','طولكرم',[['نابلس','09:00'],['قلقيلية','14:00']]],
 ['شركة باصات قلقيلية','قلقيلية',[['نابلس','08:15'],['طولكرم','13:15']]],
 ['شركة مواصلات سلفيت','سلفيت',[['نابلس','07:45'],['رام الله','12:30']]],
 ['شركة نتشة وادعيس للباصات','الخليل',[['بيت لحم','08:00'],['رام الله','11:30']]],
 ['شركة باصات عناتا - القدس','القدس',[['رام الله','08:30'],['بيت لحم','13:00']]],
 ['شركة باصات دير دبوان','رام الله والبيرة',[['نابلس','07:00'],['القدس','12:00']]],
 ['شركة باصات بيت لحم','بيت لحم',[['الخليل','08:00'],['رام الله','12:30']]],
 ['شركة باصات جنين','جنين',[['نابلس','08:00'],['طولكرم','13:00']]]
];
$demoDate1=date('Y-m-d',strtotime('+1 day'));$demoDate2=date('Y-m-d',strtotime('+2 days'));
foreach($demoRoutes as $dr){
 $check=$conn->prepare("SELECT id FROM bus_trips WHERE company_name=? LIMIT 1");
 if($check){$check->bind_param('s',$dr[0]);$check->execute();$exists=$check->get_result()->num_rows>0;$check->close();}else{$exists=true;}
 if(!$exists){foreach($dr[2] as $idx=>$route){$date=$idx===0?$demoDate1:$demoDate2;$time=$route[1];$price=20.00;$seats=30;$status='active';$companyPhone='';$companyAddress='';foreach($companies as $co){if($co[0]===$dr[0]){$companyPhone=$co[2];$companyAddress=$co[3];break;}}$ins=$conn->prepare("INSERT INTO bus_trips(company_name,company_phone,company_address,departure_city,arrival_city,trip_date,departure_time,ticket_price,total_seats,trip_status) VALUES(?,?,?,?,?,?,?,?,?,?)");if($ins){$ins->bind_param('sssssssdis',$dr[0],$companyPhone,$companyAddress,$dr[1],$route[0],$date,$time,$price,$seats,$status);$ins->execute();$ins->close();}}}
}

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['book_trip']) && !$error){
 if(!$loggedIn){header('Location: login.php?redirect=transport-buses.php');exit;}
 $tid=filter_input(INPUT_POST,'trip_id',FILTER_VALIDATE_INT);$name=trim($_POST['passenger_name']??'');$phone=trim($_POST['passenger_phone']??'');$seats=filter_input(INPUT_POST,'seats_count',FILTER_VALIDATE_INT);$notes=trim($_POST['notes']??'');
 if(!$tid||$name===''||$phone===''||!$seats||$seats<1||$seats>8){$error='تأكدي من الاسم ورقم الهاتف وعدد المقاعد (من 1 إلى 8).';}
 else{
  $s=$conn->prepare("SELECT id,total_seats FROM bus_trips WHERE id=? AND trip_status='active' AND departure_city IS NOT NULL AND arrival_city IS NOT NULL LIMIT 1");$s->bind_param('i',$tid);$s->execute();$trip=$s->get_result()->fetch_assoc();$s->close();
  if(!$trip)$error='الرحلة غير موجودة أو غير متاحة للحجز.';
  else{$s=$conn->prepare("SELECT COALESCE(SUM(seats_count),0) booked FROM bus_bookings WHERE trip_id=? AND booking_status IN ('pending','approved')");$s->bind_param('i',$tid);$s->execute();$booked=(int)($s->get_result()->fetch_assoc()['booked']??0);$s->close();$available=max(0,(int)$trip['total_seats']-$booked);
   if($seats>$available)$error='المقاعد المتاحة حاليًا: '.$available;
   else{$s=$conn->prepare("INSERT INTO bus_bookings(trip_id,user_id,passenger_name,passenger_phone,seats_count,notes,booking_status) VALUES(?,?,?,?,?,?,'pending')");$s->bind_param('iissis',$tid,$uid,$name,$phone,$seats,$notes);if($s->execute()){ $newId=(int)$conn->insert_id; $s->close(); $ticket='BUS-'.date('Y').'-'.str_pad((string)$newId,6,'0',STR_PAD_LEFT); $up=$conn->prepare('UPDATE bus_bookings SET ticket_number=? WHERE id=?'); if($up){$up->bind_param('si',$ticket,$newId);$up->execute();$up->close();} header('Location: transport-buses.php?booking=sent#my-bookings');exit;}else{$error='تعذر حفظ الحجز.';$s->close();}}
  }
 }
}
if(($_GET['booking']??'')==='sent')$success='تم إرسال طلب الحجز وحالته «قيد المراجعة». هذا طلب داخل مشروع المدينة الذكية وليس تأكيدًا مباشرًا من شركة الباصات.';
$trips=[];$q=$conn->query("SELECT t.*,COALESCE((SELECT SUM(b.seats_count) FROM bus_bookings b WHERE b.trip_id=t.id AND b.booking_status IN ('pending','approved')),0) booked_seats FROM bus_trips t WHERE t.trip_status='active' AND t.departure_city IS NOT NULL AND t.arrival_city IS NOT NULL ORDER BY t.trip_date,t.departure_time");if($q){while($r=$q->fetch_assoc()){$r['available_seats']=max(0,(int)$r['total_seats']-(int)$r['booked_seats']);$trips[]=$r;}}
$my=[];if($loggedIn){$s=$conn->prepare("SELECT b.*,t.company_name,t.departure_city,t.arrival_city,t.trip_date,t.departure_time FROM bus_bookings b JOIN bus_trips t ON t.id=b.trip_id WHERE b.user_id=? ORDER BY b.id DESC LIMIT 10");$s->bind_param('i',$uid);$s->execute();$rs=$s->get_result();while($r=$rs->fetch_assoc())$my[]=$r;$s->close();}
$labels=['pending'=>'قيد المراجعة','approved'=>'تمت الموافقة','rejected'=>'مرفوض','cancelled'=>'ملغي'];
$tripsByCompany=[];foreach($trips as $t){$tripsByCompany[$t['company_name']][]=$t;}
?>
<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>الباصات والمواصلات العامة | المدينة الذكية</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><link rel="stylesheet" href="css/residential.css"><style>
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
</style></head><body>
<main class="main-content">
<div class="page"><h1 class="page-title">حجوزات الباصات</h1><?php if($success):?><div class="notice ok"><i class="fa-solid fa-circle-check"></i> <?=e($success)?></div><?php endif;?><?php if($error):?><div class="notice bad"><i class="fa-solid fa-triangle-exclamation"></i> <?=e($error)?></div><?php endif;?>
<section id="companies"><div class="head"><div><h2>شركات الباصات</h2></div><span class="badge"><?=count($companies)?> شركات</span></div><div class="tools"><input type="search" id="companySearch" placeholder="اسم الشركة أو المحافظة أو الهاتف"><select id="cityFilter"><option value="">كل المحافظات</option><?php foreach(array_unique(array_column($companies,1)) as $city):?><option value="<?=e($city)?>"><?=e($city)?></option><?php endforeach;?></select></div><div class="companies" id="companyList">
<?php foreach($companies as $c):$companyTrips=$tripsByCompany[$c[0]]??[];?><article class="company" data-text="<?=e(mb_strtolower(implode(' ',$c),'UTF-8'))?>" data-city="<?=e($c[1])?>"><div class="company-icon"><i class="fa-solid fa-bus"></i></div><div class="company-info"><h3><?=e($c[0])?></h3><div class="meta"><span><i class="fa-solid fa-location-dot"></i> <?=e($c[1])?></span><span><i class="fa-solid fa-phone"></i> <?=e($c[2]?:'رقم الهاتف غير متوفر')?></span><span><i class="fa-solid fa-map-pin"></i> <?=e($c[3])?></span></div></div><div class="company-actions"><?php if($c[2]):?><a class="btn secondary" href="tel:<?=e(preg_replace('/[^0-9+]/','',$c[2]))?>"><i class="fa-solid fa-phone"></i> اتصال</a><?php endif;?><a class="btn secondary" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?=rawurlencode($c[0].' '.$c[1].' فلسطين')?>"><i class="fa-solid fa-map-location-dot"></i> الموقع</a><button class="btn secondary route-toggle" type="button" aria-expanded="false"><i class="fa-solid fa-route"></i> مسارات الرحلات</button></div><div class="company-routes"><?php if($companyTrips):foreach($companyTrips as $t):?><div class="route-option"><div><strong><?=e($t['departure_city'].' ← '.$t['arrival_city'])?></strong><small>التاريخ: <?=e($t['trip_date'])?> | الانطلاق: <?=e($t['departure_time'])?> | السعر: <?=number_format((float)$t['ticket_price'],2)?> شيكل | المقاعد المتاحة: <?= (int)$t['available_seats']?></small></div><button type="button" class="btn primary choose-company-trip" data-trip="<?= (int)$t['id']?>"><i class="fa-solid fa-ticket"></i> اختيار هذا المسار</button></div><?php endforeach;else:?><p class="note">لا توجد رحلات مسجلة لهذه الشركة حالياً.</p><?php endif;?></div></article><?php endforeach;?></div><p class="note">تنبيه: بيانات الشركات المنشورة في الأدلة التجارية تحتاج إلى التحقق قبل اعتمادها النهائي. ظهور الشركة هنا لا يعني أن رحلاتها متاحة للحجز الإلكتروني.</p></section>
<section id="booking"><div class="head"><div><h2>معلومات الحجز</h2></div></div><div class="booking-grid"><div class="panel"><?php if(!$loggedIn):?><h3>الحجز للمواطنين المسجلين</h3><p class="note">يمكن للزوار استعراض الشركات، لكن إرسال الحجز يتطلب تسجيل الدخول.</p><a class="btn primary" href="login.php?redirect=transport-buses.php"><i class="fa-solid fa-right-to-bracket"></i> تسجيل الدخول للحجز</a><?php else:?><form method="post" action="transport-buses.php#booking"><input type="hidden" name="book_trip" value="1"><div class="form-grid"><div class="field full"><label for="trip_id">الرحلة</label><select name="trip_id" id="trip_id" required><option value="">اختاري رحلة متاحة</option><?php foreach($trips as $t):if($t['available_seats']>0):?><option value="<?= (int)$t['id']?>"><?=e($t['company_name'].' — '.$t['departure_city'].' إلى '.$t['arrival_city'].' — '.$t['trip_date'].' '.$t['departure_time'])?></option><?php endif;endforeach;?></select></div><div class="field"><label for="passenger_name">اسم المسافر الكامل</label><input id="passenger_name" name="passenger_name" maxlength="150" required value="<?=e($userName!=='زائر'?$userName:'')?>"></div><div class="field"><label for="passenger_phone">رقم الهاتف</label><input id="passenger_phone" name="passenger_phone" maxlength="30" required placeholder=""></div><div class="field"><label for="seats_count">عدد المقاعد</label><select id="seats_count" name="seats_count"><?php for($i=1;$i<=8;$i++):?><option value="<?=$i?>"><?=$i?></option><?php endfor;?></select></div><div class="field full"><label for="notes">ملاحظات (اختياري)</label><textarea id="notes" name="notes" maxlength="500"></textarea></div><div class="field full"><button class="btn primary" type="submit"><i class="fa-solid fa-paper-plane"></i> إرسال طلب الحجز</button></div></div></form><p class="note">بعد الإرسال تصبح حالة الطلب «قيد المراجعة». هذا لا يؤكد الحجز لدى شركة الباصات؛ لا يوجد اتصال آلي بالشركات في هذه النسخة.</p><?php endif;?></div><div class="panel"><h3><i class="fa-solid fa-circle-info" style="color:var(--cyan)"></i> كيف يعمل الحجز؟</h3><p class="note">1. اختاري رحلة فعلية مسجلة في النظام.<br>2. أرسلي بيانات المسافر وعدد المقاعد.<br>3. يُحفظ الطلب بحالة «قيد المراجعة».<br>4. تظهر الحالة في قسم «حجوزاتي» بعد تسجيل الدخول.</p><div class="notice warn">الموافقة أو الرفض يحتاجان إلى واجهة إدارة مخوّلة. لا تُؤكَّد الحجوزات تلقائيًا في هذه الصفحة.</div></div></div></section>
<section id="my-bookings"><div class="head"><div><h2>حجوزاتي</h2><p>آخر عشرة طلبات حجز مرتبطة بحسابك.</p></div></div><?php if(!$loggedIn):?><div class="empty"><i class="fa-solid fa-user-lock"></i> سجّلي الدخول لمشاهدة حجوزاتك.</div><?php elseif(!$my):?><div class="empty"><i class="fa-solid fa-ticket"></i> ما عندك طلبات حجز حتى الآن.</div><?php else:?><div class="panel table-wrap"><table><thead><tr><th>رقم الطلب</th><th>الشركة</th><th>المسار</th><th>التاريخ والوقت</th><th>المقاعد</th><th>رقم التذكرة</th><th>الحالة</th></tr></thead><tbody><?php foreach($my as $b):?><tr><td>#<?= (int)$b['id']?></td><td><?=e($b['company_name'])?></td><td><?=e($b['departure_city'].' ← '.$b['arrival_city'])?></td><td><?=e($b['trip_date'].' '.$b['departure_time'])?></td><td><?= (int)$b['seats_count']?></td><td><span class="ticket-code"><?=e($b['ticket_number']??'سيصدر بعد الحجز')?></span></td><td class="<?=e($b['booking_status'])?>"><?=e($labels[$b['booking_status']]??$b['booking_status'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
<div class="footer">المدينة الذكية — الباصات والمواصلات العامة. لا تُعرض رحلات أو أسعار أو مواعيد غير مسجلة في النظام.</div></div></main>
<script>
const search=document.getElementById('companySearch'),filter=document.getElementById('cityFilter');
function renderCompanies(){const q=(search?.value||'').trim().toLocaleLowerCase('ar'),c=filter?.value||'';document.querySelectorAll('.company').forEach(x=>{const matches=(x.dataset.text||'').includes(q)&&(!c||x.dataset.city===c);x.style.display=matches?'flex':'none';});}
search?.addEventListener('input',renderCompanies);filter?.addEventListener('change',renderCompanies);
document.querySelectorAll('.route-toggle').forEach(btn=>btn.addEventListener('click',()=>{const box=btn.closest('.company').querySelector('.company-routes');const open=box.classList.toggle('open');btn.setAttribute('aria-expanded',open?'true':'false');btn.innerHTML=open?'<i class="fa-solid fa-chevron-up"></i> إخفاء المسارات':'<i class="fa-solid fa-route"></i> مسارات الرحلات';}));
document.querySelectorAll('.choose-company-trip').forEach(btn=>btn.addEventListener('click',()=>{const select=document.getElementById('trip_id');if(select){select.value=btn.dataset.trip;select.dispatchEvent(new Event('change',{bubbles:true}));}document.getElementById('booking')?.scrollIntoView({behavior:'smooth',block:'start'});}));
document.querySelectorAll('.book-company').forEach(btn=>btn.addEventListener('click',e=>{e.preventDefault();const select=document.getElementById('trip_id');if(select){const match=[...select.options].find(o=>o.value && o.textContent.includes(btn.dataset.company));if(match)select.value=match.value;}document.getElementById('booking')?.scrollIntoView({behavior:'smooth',block:'start'});}));
renderCompanies();
document.getElementById('topSearch')?.addEventListener('input',e=>{search.value=e.target.value;renderCompanies();});
function switchTab(target){document.querySelectorAll('.bus-tab').forEach(b=>b.classList.toggle('active',b.dataset.target===target));document.querySelectorAll('[data-tab-section]').forEach(sec=>sec.classList.remove('tab-visible'));if(target==='companies'){document.getElementById('companies')?.classList.add('tab-visible');}else if(target==='trips'){document.getElementById('trips')?.classList.add('tab-visible');document.getElementById('booking')?.classList.add('tab-visible');}else{document.getElementById('my-bookings')?.classList.add('tab-visible');}window.scrollTo({top:0,behavior:'smooth'});}
document.querySelectorAll('.bus-tab').forEach(b=>b.addEventListener('click',()=>switchTab(b.dataset.target)));
document.querySelectorAll('.choose-trip').forEach(b=>b.addEventListener('click',()=>{switchTab('trips');const s=document.getElementById('trip_id');if(s)s.value=b.dataset.trip;document.getElementById('booking')?.scrollIntoView({behavior:'smooth',block:'start'});}));
renderCompanies();
// عند العودة بعد إرسال الحجز، افتحي تبويب الحجوزات حتى تظهر رسالة التأكيد.
<?php if(isset($_GET['booking']) && $_GET['booking']==='sent'): ?>switchTab('my-bookings');<?php endif; ?>
</script></body></html><?php $conn->close(); ?>
