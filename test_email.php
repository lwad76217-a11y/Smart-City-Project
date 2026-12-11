<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/mail_config.php';

$mail = new PHPMailer(true);

try {
    // إعداد الاتصال بخادم Gmail
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;

    // إعداد المرسل والمستقبل
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);

    // أرسلي رسالة الاختبار إلى بريدك نفسه
    $mail->addAddress(MAIL_USERNAME);

    // محتوى الرسالة
    $mail->isHTML(true);
    $mail->Subject = 'اختبار البريد - المدينة الذكية';
    $mail->Body    = '<h2>نجاح اختبار البريد</h2>
                      <p>تم إعداد إرسال البريد الإلكتروني بنجاح.</p>';
    $mail->AltBody = 'تم إعداد إرسال البريد الإلكتروني بنجاح.';

    // إرسال الرسالة
    $mail->send();

    echo '<h2 style="color:green;">تم إرسال رسالة الاختبار بنجاح!</h2>';
    echo '<p>افتحي بريد Gmail وتحققي من وصول الرسالة.</p>';

} catch (Exception $e) {
    echo '<h2 style="color:red;">فشل إرسال الرسالة.</h2>';
    echo '<p>تحققي من إعدادات البريد وكلمة مرور التطبيق.</p>';
    echo '<p>تفاصيل الخطأ: ' . htmlspecialchars($mail->ErrorInfo) . '</p>';
}