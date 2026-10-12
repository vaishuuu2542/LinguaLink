<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: chat.php
 * Purpose: Conversation interface for connected users.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();
require_once "config/db.php";

/* Authenticate the visitor and identify the conversation partner. */
if (!isset($_SESSION["user_id"])) { header("Location: login.php"); exit(); }
$current_user_id = (int) $_SESSION["user_id"];
$partner_id = isset($_GET["user_id"]) ? (int) $_GET["user_id"] : 0;
if ($partner_id <= 0 || $partner_id === $current_user_id) { header("Location: messages.php"); exit(); }

/* Escape output and provide fallbacks for profile display elements. */
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
function getInitials($name) {
    $initials = "";
    foreach (preg_split('/\s+/', trim($name)) as $word) {
        if ($word !== "") $initials .= strtoupper(substr($word, 0, 1));
        if (strlen($initials) >= 2) break;
    }
    return $initials ?: "?";
}
function profilePicture($picture) {
    if (empty($picture)) return "";
    $picture = basename(str_replace("\\", "/", $picture));
    $path = "uploads/profile_pictures/" . $picture;
    return file_exists(__DIR__ . "/" . $path) ? $path : "";
}

/* Only connected users may open this conversation. */
$sql = "SELECT id FROM connection_requests WHERE status='accepted' AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) LIMIT 1";
$stmt = $conn->prepare($sql); $stmt->bind_param("iiii", $current_user_id, $partner_id, $partner_id, $current_user_id); $stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) { $stmt->close(); header("Location: messages.php"); exit(); } $stmt->close();

$sql = "SELECT id,name,age,mbti,country,country_flag,hobbies,profile_picture,native_language,target_language,proficiency,bio,is_online,last_seen FROM users WHERE id=? LIMIT 1";
$stmt = $conn->prepare($sql); $stmt->bind_param("i", $partner_id); $stmt->execute(); $partner = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$partner) { header("Location: messages.php"); exit(); }

/* Mark the current user active and acknowledge incoming messages. */
$stmt = $conn->prepare("UPDATE users SET is_online=1,last_seen=NOW() WHERE id=?");
if ($stmt) { $stmt->bind_param("i", $current_user_id); $stmt->execute(); $stmt->close(); }

foreach (["messages", "voice_messages"] as $table) {
    $stmt = $conn->prepare("UPDATE $table SET is_read=1,read_at=NOW() WHERE sender_id=? AND receiver_id=? AND is_read=0");
    if ($stmt) { $stmt->bind_param("ii", $partner_id, $current_user_id); $stmt->execute(); $stmt->close(); }
}

/* Load text and voice messages into one chronological conversation list. */
$all_messages = [];
$sql = "SELECT id,sender_id,receiver_id,message_text,sent_at,is_read,read_at,deleted_for_sender,deleted_for_receiver,deleted_for_everyone FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY sent_at ASC";
$stmt = $conn->prepare($sql); $stmt->bind_param("iiii", $current_user_id,$partner_id,$partner_id,$current_user_id); $stmt->execute(); $result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $all_messages[] = ["type"=>"text", "id"=>(int)$row["id"], "sender_id"=>(int)$row["sender_id"], "receiver_id"=>(int)$row["receiver_id"], "message_text"=>$row["message_text"], "sent_at"=>$row["sent_at"], "is_read"=>(int)$row["is_read"], "read_at"=>$row["read_at"], "deleted_for_sender"=>(int)$row["deleted_for_sender"], "deleted_for_receiver"=>(int)$row["deleted_for_receiver"], "deleted_for_everyone"=>(int)$row["deleted_for_everyone"]];
} $stmt->close();

$sql = "SELECT id,sender_id,receiver_id,audio_file,duration,created_at,is_read,read_at,deleted_for_sender,deleted_for_receiver,deleted_for_everyone FROM voice_messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY created_at ASC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("iiii", $current_user_id,$partner_id,$partner_id,$current_user_id); $stmt->execute(); $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $all_messages[] = ["type"=>"voice", "id"=>(int)$row["id"], "sender_id"=>(int)$row["sender_id"], "receiver_id"=>(int)$row["receiver_id"], "audio_file"=>$row["audio_file"], "duration"=>$row["duration"], "sent_at"=>$row["created_at"], "is_read"=>(int)$row["is_read"], "read_at"=>$row["read_at"], "deleted_for_sender"=>(int)$row["deleted_for_sender"], "deleted_for_receiver"=>(int)$row["deleted_for_receiver"], "deleted_for_everyone"=>(int)$row["deleted_for_everyone"]];
    } $stmt->close();
}
usort($all_messages, function($a,$b){ return strtotime($a["sent_at"]) <=> strtotime($b["sent_at"]); });
$partner_name = $partner["name"]; $partner_picture = profilePicture($partner["profile_picture"]); $partner_initials = getInitials($partner_name);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Chat with <?= e($partner_name) ?> | LinguaLink</title>
<style>
/* Shared visual tokens and page-level layout. */
:root{
    --plum-950:#241936;
    --plum-900:#302044;
    --plum-800:#463064;
    --plum-700:#60458f;
    --purple:#7657c9;
    --purple-2:#9277df;
    --lavender:#f1ecff;
    --lavender-2:#e6dcff;
    --surface:#ffffff;
    --surface-soft:#fbf9ff;
    --page:#f5f1ff;
    --text:#302640;
    --muted:#8f84a6;
    --line:#e9e1f7;
    --success:#52c995;
    --danger:#c45b78;
    --shadow:0 22px 65px rgba(66,43,112,.14);
}

*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{
    margin:0;
    min-height:100vh;
    color:var(--text);
    font-family:Inter,"Segoe UI",Arial,sans-serif;
    background:
        radial-gradient(circle at 0% 0%,rgba(191,164,255,.32),transparent 32%),
        radial-gradient(circle at 100% 100%,rgba(219,202,255,.42),transparent 35%),
        var(--page);
}
button,textarea,input{font:inherit}
button{cursor:pointer}
button:disabled{cursor:not-allowed;opacity:.6}
button:focus-visible,textarea:focus-visible{outline:3px solid rgba(118,87,201,.25);outline-offset:3px}

.page{width:min(1120px,94%);margin:0 auto;padding:26px 0 34px}
.back-link{
    display:inline-flex;align-items:center;gap:7px;
    margin:0 0 15px 4px;
    color:var(--purple);font-size:13px;font-weight:800;
    text-decoration:none;transition:transform .2s ease,color .2s ease;
}
.back-link:hover{color:var(--plum-900);transform:translateX(-3px)}

.chat-card{
    position:relative;overflow:hidden;
    border:1px solid rgba(226,216,247,.95);
    border-radius:30px;
    background:rgba(255,255,255,.91);
    box-shadow:var(--shadow);
    backdrop-filter:blur(18px);
}

/* Conversation header and expandable partner profile. */
.chat-header{
    position:relative;isolation:isolate;
    padding:30px 36px 26px;
    color:#fff;
    background:
        radial-gradient(circle at 92% 8%,rgba(207,188,255,.26),transparent 25%),
        linear-gradient(135deg,#2d2148 0%,#4c3579 53%,#7657c9 100%);
}
.chat-header:after{
    content:"";position:absolute;right:-90px;bottom:-120px;z-index:-1;
    width:300px;height:300px;border:1px solid rgba(255,255,255,.1);
    border-radius:50%;box-shadow:0 0 0 28px rgba(255,255,255,.035),0 0 0 56px rgba(255,255,255,.025);
}
.header-main{display:flex;align-items:center;justify-content:space-between;gap:20px}
.partner-heading{display:flex;align-items:center;gap:15px;min-width:0}
.avatar{
    width:66px;height:66px;flex:0 0 66px;
    display:flex;align-items:center;justify-content:center;overflow:hidden;
    border:3px solid rgba(255,255,255,.85);border-radius:23px;
    background:linear-gradient(135deg,#e5d9ff,#bda8f6);
    color:#59408e;font-size:22px;font-weight:850;
    box-shadow:0 8px 24px rgba(24,13,52,.2);
}
.avatar img{width:100%;height:100%;object-fit:cover}
.partner-name{margin:0 0 7px;font-size:clamp(22px,4vw,31px);font-weight:850;letter-spacing:-.7px;overflow-wrap:anywhere}
.partner-status{display:flex;align-items:center;gap:8px;color:#e8e0ff;font-size:12px;font-weight:600}
.status-dot{width:9px;height:9px;border:2px solid rgba(255,255,255,.7);border-radius:50%;background:var(--success);box-shadow:0 0 0 4px rgba(82,201,149,.12)}
.header-actions{display:flex;align-items:center;gap:8px}
.header-button{
    width:42px;height:42px;
    display:inline-flex;align-items:center;justify-content:center;
    border:1px solid rgba(255,255,255,.2);border-radius:14px;
    color:#fff;background:rgba(255,255,255,.1);
    box-shadow:0 5px 15px rgba(20,10,45,.08);
    transition:background .2s ease,transform .2s ease,border-color .2s ease;
}
.header-button:hover{background:rgba(255,255,255,.2);border-color:rgba(255,255,255,.4);transform:translateY(-2px)}

.profile-panel{
    display:none;margin-top:22px;padding:18px;
    border:1px solid rgba(255,255,255,.18);border-radius:20px;
    background:rgba(255,255,255,.09);box-shadow:inset 0 1px 0 rgba(255,255,255,.08);
}
.profile-panel.visible{display:block;animation:fadeDown .2s ease}
@keyframes fadeDown{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.profile-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.profile-item{padding:12px 13px;border:1px solid rgba(255,255,255,.1);border-radius:14px;background:rgba(255,255,255,.08)}
.profile-label{display:block;margin-bottom:6px;color:rgba(255,255,255,.62);font-size:9px;font-weight:850;letter-spacing:.8px;text-transform:uppercase}
.profile-value{display:block;color:#fff;font-size:12px;line-height:1.55;overflow-wrap:anywhere}

/* Language summary and scrollable message history. */
.language-strip{
    display:flex;flex-wrap:wrap;gap:8px;
    padding:15px 30px;
    border-bottom:1px solid var(--line);
    background:rgba(255,255,255,.96);
}
.language-pill{
    padding:7px 11px;
    border:1px solid #e5dbfa;border-radius:999px;
    color:#7053b8;background:#f7f3ff;
    font-size:10px;font-weight:800;letter-spacing:.1px;
}

.messages-area{
    height:510px;overflow-y:auto;
    padding:26px clamp(17px,4vw,34px) 24px;
    background:linear-gradient(180deg,#fcfaff 0%,#f9f6ff 100%);
    scrollbar-width:thin;scrollbar-color:#d4c5f3 transparent;
}
.messages-area::-webkit-scrollbar{width:7px}
.messages-area::-webkit-scrollbar-thumb{border-radius:999px;background:#d4c5f3}
.messages-area::-webkit-scrollbar-track{background:transparent}
.empty-chat{padding:95px 20px;color:var(--muted);text-align:center;font-size:14px;line-height:1.8}
.empty-chat strong{color:var(--plum-800);font-size:15px}

/* Message bubbles, timestamps, read receipts, and voice controls. */
.message-row{display:flex;margin:13px 0;animation:messageIn .18s ease}
@keyframes messageIn{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}
.message-row.mine{justify-content:flex-end}
.message-row.theirs{justify-content:flex-start}
.message-content{position:relative;max-width:min(74%,480px);min-width:0}
.message-bubble{
    padding:11px 14px;
    border:1px solid transparent;
    border-radius:19px;
    font-size:13px;line-height:1.6;
    overflow-wrap:anywhere;word-break:break-word;
    user-select:text;
}
.theirs .message-bubble{
    border-color:#e7def8;
    border-bottom-left-radius:6px;
    color:#493b64;background:#eee8ff;
}
.mine .message-bubble{
    border-bottom-right-radius:6px;
    color:#fff;
    background:linear-gradient(135deg,#6549b8,#8a6cda);
    box-shadow:0 5px 15px rgba(104,76,180,.12);
}
.message-meta{display:flex;justify-content:flex-end;align-items:center;gap:6px;margin:6px 4px 0;color:#a49ab9;font-size:10px}
.receipt{color:#8065d2;font-size:13px;font-weight:800}
.voice-message{min-width:225px}
.voice-label{margin-bottom:9px;font-size:11px;font-weight:850;letter-spacing:.1px}
.voice-message audio{display:block;width:100%;max-width:285px;height:36px;border-radius:999px}
.voice-message audio::-webkit-media-controls-panel{background:#f4efff}
.message-actions{position:relative;margin-top:3px;text-align:right}
.delete-trigger{
    padding:1px 7px;border:0;border-radius:9px;
    color:#9b90b1;background:transparent;font-size:17px;line-height:1.3;
    transition:background .2s ease,color .2s ease;
}
.delete-trigger:hover{color:#6549a8;background:#e8defb}
.delete-menu{
    display:none;position:absolute;right:0;bottom:29px;z-index:30;
    min-width:190px;padding:6px;
    border:1px solid #e1d5f5;border-radius:15px;
    background:rgba(255,255,255,.98);
    box-shadow:0 18px 45px rgba(63,42,105,.2);
    text-align:left;animation:menuIn .16s ease;
}
.delete-menu.visible{display:block}
@keyframes menuIn{from{opacity:0;transform:translateY(4px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
.delete-option{display:block;width:100%;padding:10px 11px;border:0;border-radius:10px;color:#4d3b6d;background:transparent;font-size:12px;font-weight:650;text-align:left}
.delete-option:hover{background:#f3edff}
.delete-option.danger{color:var(--danger)}
.delete-option.danger:hover{background:#fff0f4}
.deleted-message{border:1px dashed #c9bce2!important;color:#8e82a7!important;background:#f1ecf8!important;font-style:italic;box-shadow:none!important}

.composer-area{padding:20px 25px 23px;border-top:1px solid var(--line);background:rgba(255,255,255,.98)}
.composer-tools{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.tool-button{
    display:inline-flex;align-items:center;gap:5px;
    padding:8px 12px;border:1px solid #e5dbf8;border-radius:12px;
    color:#7658c2;background:#fbf9ff;
    font-size:11px;font-weight:800;
    transition:background .2s ease,border-color .2s ease,transform .2s ease;
}
.tool-button:hover{border-color:#cdbcf1;background:#f1eaff;transform:translateY(-1px)}
.emoji-panel{display:none;flex-wrap:wrap;gap:6px;margin-bottom:12px;padding:12px;border:1px solid #e5dbf8;border-radius:16px;background:#fbf9ff}
.emoji-panel.visible{display:flex;animation:fadeDown .18s ease}
.emoji{width:35px;height:35px;border:0;border-radius:10px;background:transparent;font-size:19px;transition:background .15s ease,transform .15s ease}
.emoji:hover{background:#eee5ff;transform:scale(1.08)}
.recording-panel{display:none;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;padding:13px 15px;border:1px solid #e1d5fa;border-radius:16px;color:#7658c2;background:#f4efff;font-size:12px;font-weight:800}
.recording-panel.visible{display:flex;animation:fadeDown .18s ease}
.stop-recording{padding:8px 12px;border:0;border-radius:10px;color:#fff;background:#8065d2;font-size:11px;font-weight:800;transition:background .2s ease}
.stop-recording:hover{background:#6047b5}
.composer-form{display:flex;align-items:flex-end;gap:10px}
.message-input{
    width:100%;min-height:49px;max-height:140px;resize:vertical;
    padding:13px 15px;border:1px solid #e5dbf8;border-radius:17px;
    outline:none;color:var(--text);background:#fbf9ff;
    font-size:13px;line-height:1.5;
    transition:border-color .2s ease,box-shadow .2s ease,background .2s ease;
}
.message-input:focus{border-color:#b8a1ed;background:#fff;box-shadow:0 0 0 4px rgba(118,87,201,.09)}
.send-button{
    min-width:83px;height:49px;padding:0 17px;
    border:0;border-radius:16px;color:#fff;
    background:linear-gradient(135deg,#6549b8,#8b6cda);
    box-shadow:0 8px 20px rgba(104,76,180,.2);
    font-size:12px;font-weight:850;
    transition:transform .2s ease,box-shadow .2s ease,filter .2s ease;
}
.send-button:hover{filter:brightness(1.04);transform:translateY(-2px);box-shadow:0 11px 25px rgba(104,76,180,.27)}
.translation-result{display:none;margin-top:12px;padding:12px 14px;border:1px solid #e4d9f8;border-radius:13px;color:#76688e;background:#faf7ff;font-size:11px;line-height:1.6}
.translation-result.visible{display:block}
.helper-text{margin-top:11px;color:#aaa0bb;font-size:10px;line-height:1.5;text-align:center}

@media(max-width:760px){
    .page{width:96%;padding:16px 0 22px}
    .chat-card{border-radius:23px}
    .chat-header{padding:22px 18px 20px}
    .partner-heading{gap:11px}
    .avatar{width:55px;height:55px;flex-basis:55px;border-radius:18px;font-size:19px}
    .partner-name{font-size:22px;letter-spacing:-.4px}
    .header-button{width:38px;height:38px;border-radius:12px}
    .profile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .language-strip{padding:12px 16px}
    .messages-area{height:calc(100vh - 390px);min-height:390px;max-height:600px;padding:20px 13px}
    .message-content{max-width:86%}
    .message-bubble{padding:10px 12px;font-size:12.5px}
    .voice-message{min-width:0;width:min(245px,65vw)}
    .composer-area{padding:15px 13px 17px}
    .composer-form{gap:7px}
    .message-input{min-height:46px;padding:12px;font-size:12px}
    .send-button{min-width:67px;height:46px;padding:0 12px;border-radius:14px}
    .delete-menu{position:fixed;right:auto;bottom:auto}
}

@media(max-width:420px){
    .header-main{gap:10px}
    .partner-status{font-size:11px}
    .header-actions{gap:5px}
    .header-button{width:35px;height:35px}
    .profile-grid{gap:7px}
    .profile-item{padding:10px}
    .composer-tools{gap:6px}
    .tool-button{padding:7px 9px;font-size:10px}
    .helper-text{font-size:9px}
}
</style>
</head>
<body>
<!-- Conversation shell: partner context, language summary, history, and composer. -->
<div class="page"><a href="messages.php" class="back-link">← Back to messages</a><div class="chat-card">
<header class="chat-header"><div class="header-main"><div class="partner-heading"><div class="avatar"><?php if($partner_picture): ?><img src="<?= e($partner_picture) ?>" alt="<?= e($partner_name) ?>"><?php else: ?><?= e($partner_initials) ?><?php endif; ?></div><div><h1 class="partner-name"><?= e($partner_name) ?></h1><div class="partner-status"><span class="status-dot" id="statusDot"></span><span id="statusText"><?= (int)$partner["is_online"]===1 ? "Online now" : "Offline" ?></span></div></div></div><button type="button" class="header-button" onclick="toggleProfile()">ⓘ</button></div>
<div class="profile-panel" id="profilePanel"><div class="profile-grid"><?php foreach(["Age"=>$partner["age"]?:"Not provided","MBTI"=>$partner["mbti"]?:"Not provided","Country"=>(($partner["country_flag"]?:"")." ".($partner["country"]?:"Not provided")),"Hobbies"=>$partner["hobbies"]?:"Not provided"] as $label=>$value): ?><div class="profile-item"><span class="profile-label"><?= e($label) ?></span><span class="profile-value"><?= e($value) ?></span></div><?php endforeach; ?></div><?php if(!empty($partner["bio"])): ?><div style="margin-top:14px"><span class="profile-label">About</span><span class="profile-value"><?= nl2br(e($partner["bio"])) ?></span></div><?php endif; ?></div></header>
<div class="language-strip"><span class="language-pill">Native: <?= e($partner["native_language"]) ?></span><span class="language-pill">Learning: <?= e($partner["target_language"]) ?></span><?php if(!empty($partner["proficiency"])): ?><span class="language-pill">Level: <?= e($partner["proficiency"]) ?></span><?php endif; ?></div>
<main class="messages-area" id="messagesArea">
<?php if(empty($all_messages)): ?><div class="empty-chat">🌷<br><strong>Start your language exchange</strong><div>Send a message and begin practicing together.</div></div><?php else: foreach($all_messages as $message): $is_mine=(int)$message["sender_id"]===$current_user_id; $hidden_for_me=$is_mine ? $message["deleted_for_sender"] : $message["deleted_for_receiver"]; if($hidden_for_me && !$message["deleted_for_everyone"]) continue; $row_class=$is_mine?"mine":"theirs"; $time=date("g:i A",strtotime($message["sent_at"])); $deleted=(int)$message["deleted_for_everyone"]===1; ?>
<div class="message-row <?= $row_class ?>"><div class="message-content"><div class="message-bubble <?= $deleted?'deleted-message':'' ?>">
<?php if($deleted): ?>This message was deleted.<?php elseif($message["type"]==='text'): ?><?= nl2br(e($message["message_text"])) ?><?php else: $audio_filename=basename(str_replace("\\","/",$message["audio_file"])); $audio_url="uploads/voice_messages/".rawurlencode($audio_filename); ?><div class="voice-message"><div class="voice-label">🎙️ Voice message</div><audio controls preload="metadata" src="<?= e($audio_url) ?>"></audio><?php if($message["duration"]!==null): ?><div style="margin-top:7px;font-size:10px">Duration: <?= e($message["duration"]) ?> sec</div><?php endif; ?></div><?php endif; ?></div>
<div class="message-meta"><span><?= e($time) ?></span><?php if($is_mine): ?><span class="receipt"><?= (int)$message["is_read"]===1?'✓✓':'✓' ?></span><?php endif; ?></div>
<?php if(!$deleted): ?><div class="message-actions"><button type="button" class="delete-trigger" data-message-id="<?= $message["id"] ?>" data-message-type="<?= e($message["type"]) ?>" aria-label="Message options">⋯</button><div class="delete-menu"><button class="delete-option" type="button" onclick="deleteMessage(<?= $message["id"] ?>,'<?= $message["type"] ?>','me')">Delete for me</button><?php if($is_mine): ?><button class="delete-option danger" type="button" onclick="deleteMessage(<?= $message["id"] ?>,'<?= $message["type"] ?>','everyone')">Delete for everyone</button><?php endif; ?></div></div><?php endif; ?></div></div>
<?php endforeach; endif; ?></main>
<section class="composer-area"><div class="composer-tools"><button class="tool-button" type="button" onclick="toggleEmojiPanel()">😊 Emoji</button><button class="tool-button" type="button" onclick="startVoiceRecording()" id="voiceButton">🎙️ Voice</button><button class="tool-button" type="button" onclick="showTranslationHelper()">🌐 Translate</button></div><div class="emoji-panel" id="emojiPanel"><?php foreach(["😊","😂","❤️","🥰","😍","😭","✨","🌷","🤍","👏","🙏","😅","🤣","🥹","🌸","☕","🫶","👍"] as $emoji): ?><button type="button" class="emoji" onclick="insertEmoji('<?= $emoji ?>')"><?= $emoji ?></button><?php endforeach; ?></div><div class="recording-panel" id="recordingPanel"><span>🔴 Recording... <span id="recordingTime">00:00</span></span><button type="button" class="stop-recording" onclick="stopVoiceRecording()">Stop & Send</button></div><form class="composer-form" action="send_message.php" method="POST" id="messageForm"><input type="hidden" name="receiver_id" value="<?= $partner_id ?>"><textarea class="message-input" id="messageInput" name="message_text" placeholder="Write a message..." rows="1" required></textarea><button class="send-button" type="submit">Send ↑</button></form><div class="translation-result" id="translationResult">Copy your message and translate it using your preferred translation tool.</div><div class="helper-text">Press Ctrl + Enter to send · Right-click or long-press a message for options 🌷</div></section>
</div></div>
<script>
/* Browser-side controls for profile, messages, recording, and presence. */
const partnerId=<?= json_encode($partner_id) ?>,messageInput=document.getElementById('messageInput'),messagesArea=document.getElementById('messagesArea'),recordingPanel=document.getElementById('recordingPanel'),recordingTime=document.getElementById('recordingTime'),voiceButton=document.getElementById('voiceButton');let mediaRecorder=null,audioChunks=[],recordingStartedAt=0,recordingTimer=null,longPressTimer=null;
function toggleProfile(){document.getElementById('profilePanel').classList.toggle('visible')}function toggleEmojiPanel(){document.getElementById('emojiPanel').classList.toggle('visible')}function insertEmoji(emoji){const s=messageInput.selectionStart,e=messageInput.selectionEnd;messageInput.value=messageInput.value.substring(0,s)+emoji+messageInput.value.substring(e);messageInput.focus();messageInput.selectionStart=messageInput.selectionEnd=s+emoji.length}function showTranslationHelper(){document.getElementById('translationResult').classList.toggle('visible')}
function closeMenus(){document.querySelectorAll('.delete-menu.visible').forEach(m=>m.classList.remove('visible'))}function toggleMenu(button){closeMenus();button.nextElementSibling.classList.toggle('visible')}
document.querySelectorAll('.delete-trigger').forEach(button=>{button.addEventListener('click',e=>{e.stopPropagation();toggleMenu(button)});button.addEventListener('contextmenu',e=>{e.preventDefault();e.stopPropagation();toggleMenu(button)});button.parentElement.parentElement.addEventListener('contextmenu',e=>{if(e.target.closest('audio,button'))return;e.preventDefault();toggleMenu(button)});button.parentElement.parentElement.addEventListener('touchstart',e=>{longPressTimer=setTimeout(()=>{toggleMenu(button)},600)},{passive:true});['touchend','touchmove','touchcancel'].forEach(type=>button.parentElement.parentElement.addEventListener(type,()=>clearTimeout(longPressTimer),{passive:true}))});document.addEventListener('click',e=>{if(!e.target.closest('.message-actions'))closeMenus()});
async function deleteMessage(id,type,deleteType){closeMenus();let text=deleteType==='everyone'?'Delete this message for everyone?':'Delete this message only for you?';if(!confirm(text))return;const endpoint=type==='voice'?'delete_voice_message.php':'delete_message.php';const data=new FormData();data.append('message_id',id);data.append('delete_type',deleteType);try{const response=await fetch(endpoint,{method:'POST',body:data,credentials:'same-origin'});const result=await response.json();if(!result.success){alert(result.message||'Could not delete message.');return}location.reload()}catch(error){alert('An error occurred while deleting the message.')}}
function formatTime(s){return String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0')}function updateRecordingTime(){recordingTime.textContent=formatTime(Math.floor((Date.now()-recordingStartedAt)/1000))}
async function startVoiceRecording(){if(!navigator.mediaDevices?.getUserMedia){alert('Voice recording is not supported by this browser.');return}if(mediaRecorder?.state==='recording')return;try{const stream=await navigator.mediaDevices.getUserMedia({audio:true});audioChunks=[];let mimeType=MediaRecorder.isTypeSupported('audio/webm')?'audio/webm':MediaRecorder.isTypeSupported('audio/ogg')?'audio/ogg':'';mediaRecorder=mimeType?new MediaRecorder(stream,{mimeType}):new MediaRecorder(stream);mediaRecorder.ondataavailable=e=>{if(e.data?.size>0)audioChunks.push(e.data)};mediaRecorder.onstop=async()=>{stream.getTracks().forEach(t=>t.stop());await uploadVoiceMessage(new Blob(audioChunks,{type:mediaRecorder.mimeType||'audio/webm'}),Math.max(1,Math.floor((Date.now()-recordingStartedAt)/1000)))};mediaRecorder.start();recordingStartedAt=Date.now();recordingPanel.classList.add('visible');voiceButton.disabled=true;recordingTimer=setInterval(updateRecordingTime,1000);updateRecordingTime()}catch(e){alert('Microphone permission was denied or unavailable.')}}function stopVoiceRecording(){if(!mediaRecorder||mediaRecorder.state!=='recording')return;clearInterval(recordingTimer);recordingPanel.classList.remove('visible');voiceButton.disabled=false;mediaRecorder.stop()}
async function uploadVoiceMessage(blob,duration){const data=new FormData();data.append('partner_id',String(partnerId));data.append('audio',blob,'voice_'+Date.now()+'.webm');data.append('duration',String(duration));try{voiceButton.disabled=true;const response=await fetch('save_voice_message.php',{method:'POST',body:data});const result=await response.json();if(!result.success){alert(result.message||'Could not send voice message.');return}location.reload()}catch(e){alert('An error occurred while sending the voice message.')}finally{voiceButton.disabled=false}}
function updateActivity(){fetch('update_activity.php',{credentials:'same-origin'}).catch(()=>{})}async function checkOnlineStatus(){try{const r=await fetch('check_online_status.php?user_id='+partnerId);const x=await r.json();const online=x.is_online===true||x.is_online===1||x.is_online==='1';document.getElementById('statusText').textContent=online?'Online now':'Offline';document.getElementById('statusDot').style.background=online?'#42b883':'#b9aebe'}catch(e){}}
messageInput.addEventListener('keydown',e=>{if(e.ctrlKey&&e.key==='Enter'){e.preventDefault();document.getElementById('messageForm').requestSubmit()}});document.getElementById('messageForm').addEventListener('submit',e=>{if(!messageInput.value.trim())e.preventDefault()});messagesArea.scrollTop=messagesArea.scrollHeight;updateActivity();setInterval(updateActivity,60000);checkOnlineStatus();setInterval(checkOnlineStatus,10000);
</script></body></html>
