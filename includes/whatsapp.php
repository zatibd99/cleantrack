<?php
/**
 * WhatsApp Notification - Alam Flora Premium Version
 * Guna WhatsApp Click to Chat dengan ayat cantik
 */

// Function to format Malaysian phone numbers
function formatPhoneNumber($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // If Malaysian number starts with 01x, convert to 60xx
    if (substr($phone, 0, 2) == '01') {
        $phone = '60' . substr($phone, 1);
    }
    // If already have 60 at start, ensure no + 
    if (substr($phone, 0, 2) == '60') {
        $phone = $phone;
    }
    
    return $phone;
}

// NOTIFICATION 1: When lorry is on the way (OTW)
function sendWhatsAppOTW($resident_phone, $resident_name, $contractor_name, $address, $job_id) {
    $phone = formatPhoneNumber($resident_phone);
    
    $message = "*CLEANTRACK by ALAM FLORA* %0A%0A" .
               "Assalamualaikum & Selamat Sejahtera, *$resident_name*!%0A%0A" .
               "*Status: LORI DALAM PERJALANAN* %0A%0A" .
               "Lori *$contractor_name* sedang menuju ke lokasi anda:%0A" .
               "*$address*%0A%0A" .
               "*Anggaran masa tiba: 30-60 minit*%0A%0A" .
               "Tips: Sila pastikan sampah anda sedia untuk dikutip.%0A%0A" .
               "Terima kasih kerana menggunakan perkhidmatan Alam Flora.%0A" .
               "Bersama kita jaga kebersihan, untuk masa depan lebih hijau! %0A%0A" .
               "www.cleantrack.com.my";
    
    return "https://wa.me/$phone?text=$message";
}

// NOTIFICATION 2: Day before reminder
function sendWhatsAppReminder($resident_phone, $resident_name, $day, $date, $time, $address) {
    $phone = formatPhoneNumber($resident_phone);
    
    $message = "*CLEANTRACK by ALAM FLORA* %0A%0A" .
               "Assalamualaikum & Selamat Sejahtera, *$resident_name*!%0A%0A" .
               "*INGATAN: JADUAL KUTIPAN ESOK* %0A%0A" .
               "Tarikh: *$day, $date*%0A" .
               "Masa: *$time*%0A" .
               "Lokasi: *$address*%0A%0A" .
               "*Peringatan mesra:*%0A" .
               "• Letakkan tong sampah di hadapan rumah sebelum jam 7:00 pagi%0A" .
               "• Asingkan sisa kitar semula jika ada%0A" .
               "• Pastikan tong tidak terhalang%0A%0A" .
               "Jom kita sama-sama jadikan kawasan kita bersih dan nyaman! %0A%0A" .
               "www.cleantrack.com.my";
    
    return "https://wa.me/$phone?text=$message";
}

// NOTIFICATION 3: When collection is completed
function sendWhatsAppCompleted($resident_phone, $resident_name, $job_id) {
    $phone = formatPhoneNumber($resident_phone);
    $rate_link = "www.cleantrack.com.my/rate/$job_id";
    
    $message = "*CLEANTRACK by ALAM FLORA* %0A%0A" .
               "Assalamualaikum & Selamat Sejahtera, *$resident_name*!%0A%0A" .
               "✅ *KUTIPAN TELAH SELESAI* ✅%0A%0A" .
               "Alhamdulillah, kutipan sampah di lokasi anda telah selesai.%0A" .
               "Terima kasih kerana bekerjasama!%0A%0A" .
               "⭐ *Nilai perkhidmatan kami*%0A" .
               "Klik link di bawah untuk beri rating:%0A" .
               "$rate_link%0A%0A" .
               "Sebarang pertanyaan, hubungi 017 - 2256 484.%0A%0A" .
               "Bersama kita jaga kebersihan, untuk masa depan lebih hijau! %0A%0A" .
               "www.cleantrack.com.my";
    
    return "https://wa.me/$phone?text=$message";
}

// FUNCTION untuk redirect terus (guna dalam start-job.php) - LORI OTW
function redirectToWhatsAppOTW($resident_phone, $resident_name, $contractor_name, $address, $job_id) {
    $link = sendWhatsAppOTW($resident_phone, $resident_name, $contractor_name, $address, $job_id);
    header("Location: $link");
    exit();
}

// FUNCTION untuk redirect reminder
function redirectToWhatsAppReminder($resident_phone, $resident_name, $day, $date, $time, $address) {
    $link = sendWhatsAppReminder($resident_phone, $resident_name, $day, $date, $time, $address);
    header("Location: $link");
    exit();
}

// FUNCTION untuk redirect completed
function redirectToWhatsAppCompleted($resident_phone, $resident_name, $job_id) {
    $link = sendWhatsAppCompleted($resident_phone, $resident_name, $job_id);
    header("Location: $link");
    exit();
}

// FUNCTION untuk dapatkan link button (guna dalam dashboard)
function getWhatsAppOTWButton($resident_phone, $resident_name, $contractor_name, $address, $job_id, $label = 'Notify Resident') {
    $link = sendWhatsAppOTW($resident_phone, $resident_name, $contractor_name, $address, $job_id);
    
    return "<a href='$link' target='_blank' class='btn-wa'>
        <i class='fab fa-whatsapp'></i> $label
    </a>";
}

// FUNCTION untuk dapatkan link button versi kecil
function getWhatsAppOTWButtonSmall($resident_phone, $resident_name, $contractor_name, $address, $job_id) {
    $link = sendWhatsAppOTW($resident_phone, $resident_name, $contractor_name, $address, $job_id);
    
    return "<a href='$link' target='_blank' class='btn-wa-small' title='WhatsApp Resident'>
        <i class='fab fa-whatsapp'></i>
    </a>";
}

// BACKWARD COMPATIBILITY - untuk fungsi lama (kalau ada yang masih guna)
function sendWhatsAppOTW_old($resident_phone, $contractor_name, $address, $job_id) {
    $phone = formatPhoneNumber($resident_phone);
    $message = "🚛 *CleanTrack Alert* 🚛%0A%0A" .
               "Assalamualaikum, *$contractor_name* dalam perjalanan!%0A" .
               "Lokasi: $address%0A%0A" .
               "Sila tunggu. Terima kasih! 🌿";
    
    return "https://wa.me/$phone?text=$message";
}

function getWhatsAppButton_old($resident_phone, $contractor_name, $address, $job_id) {
    $link = sendWhatsAppOTW_old($resident_phone, $contractor_name, $address, $job_id);
    return "<a href='$link' target='_blank' class='btn-notify-wa'>📱 Notify Resident</a>";
}

function redirectToWhatsApp_old($resident_phone, $contractor_name, $address, $job_id) {
    $link = sendWhatsAppOTW_old($resident_phone, $contractor_name, $address, $job_id);
    header("Location: $link");
    exit();
}
?>