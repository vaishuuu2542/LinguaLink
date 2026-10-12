<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: my_profile.php
 * Purpose: Authenticated user profile display and editing workflow.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/db.php";

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

function getCountryCode($country) {
    $country_codes = [
        "India" => "in", "China" => "cn", "United States" => "us",
        "United Kingdom" => "gb", "Japan" => "jp", "South Korea" => "kr",
        "Canada" => "ca", "Australia" => "au", "Germany" => "de",
        "France" => "fr", "Other" => null
    ];
    return $country_codes[$country] ?? null;
}

function getPictureFilename($picture) {
    $picture = trim((string)($picture ?? ""));
    return $picture === "" ? "" : basename(str_replace("\\", "/", $picture));
}

$user_id = (int)$_SESSION["user_id"];

$mbti_options = ["INTJ","INTP","ENTJ","ENTP","INFJ","INFP","ENFJ","ENFP","ISTJ","ISFJ","ESTJ","ESFJ","ISTP","ISFP","ESTP","ESFP"];
$country_options = ["India","China","United States","United Kingdom","Japan","South Korea","Canada","Australia","Germany","France","Other"];
$proficiency_options = ["Beginner","Intermediate","Advanced"];

$upload_directory = __DIR__ . "/uploads/profile_pictures/";
if (!is_dir($upload_directory)) {
    mkdir($upload_directory, 0755, true);
}

$stmt = $conn->prepare("SELECT id,name,age,mbti,country,country_flag,hobbies,profile_picture,email,native_language,target_language,proficiency,bio FROM users WHERE id = ?");
if (!$stmt) die("Database error: " . $conn->error);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$name = $user["name"] ?? "";
$age = $user["age"] ?? "";
$mbti = $user["mbti"] ?? "";
$country = $user["country"] ?? "";
$hobbies = $user["hobbies"] ?? "";
$profile_picture = $user["profile_picture"] ?? "";
$email = $user["email"] ?? "";
$native_language = $user["native_language"] ?? "";
$target_language = $user["target_language"] ?? "";
$proficiency = $user["proficiency"] ?? "";
$bio = $user["bio"] ?? "";
$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $age = trim($_POST["age"] ?? "");
    $mbti = trim($_POST["mbti"] ?? "");
    $country = trim($_POST["country"] ?? "");
    $hobbies = trim($_POST["hobbies"] ?? "");
    $native_language = trim($_POST["native_language"] ?? "");
    $target_language = trim($_POST["target_language"] ?? "");
    $proficiency = trim($_POST["proficiency"] ?? "");
    $bio = trim($_POST["bio"] ?? "");
    $current_picture_filename = getPictureFilename($profile_picture);
    $new_profile_picture = $current_picture_filename;

    if (empty($name) || empty($age) || empty($country) || empty($native_language) || empty($target_language) || empty($proficiency)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!is_numeric($age) || $age < 13 || $age > 100) {
        $error_message = "Age must be between 13 and 100.";
    } elseif (!empty($mbti) && !in_array($mbti, $mbti_options, true)) {
        $error_message = "Please select a valid MBTI type.";
    } elseif (!in_array($country, $country_options, true)) {
        $error_message = "Please select a valid country.";
    } elseif (!in_array($proficiency, $proficiency_options, true)) {
        $error_message = "Please select a valid proficiency level.";
    } elseif (strlen($name) > 100) {
        $error_message = "Name cannot exceed 100 characters.";
    } elseif (strlen($native_language) > 100) {
        $error_message = "Native language cannot exceed 100 characters.";
    } elseif (strlen($target_language) > 100) {
        $error_message = "Target language cannot exceed 100 characters.";
    } elseif (strlen($hobbies) > 500) {
        $error_message = "Hobbies cannot exceed 500 characters.";
    } elseif (strlen($bio) > 1000) {
        $error_message = "Bio cannot exceed 1000 characters.";
    } else {
        if (isset($_POST["remove_profile_picture"]) && $_POST["remove_profile_picture"] === "1") {
            if (!empty($current_picture_filename)) {
                $old_file = $upload_directory . $current_picture_filename;
                if (file_exists($old_file) && is_file($old_file)) unlink($old_file);
            }
            $new_profile_picture = "";
        }

        if (isset($_FILES["profile_picture"]) && $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE) {
            $file_error = $_FILES["profile_picture"]["error"];
            $file_size = $_FILES["profile_picture"]["size"];
            $temporary_file = $_FILES["profile_picture"]["tmp_name"];

            if ($file_error !== UPLOAD_ERR_OK) {
                $error_message = "There was a problem uploading your image.";
            } elseif ($file_size > 5 * 1024 * 1024) {
                $error_message = "Profile picture must be smaller than 5 MB.";
            } else {
                $image_information = @getimagesize($temporary_file);
                $allowed_mime_types = ["image/jpeg","image/png","image/webp"];
                $detected_mime_type = $image_information["mime"] ?? "";

                if ($image_information === false || !in_array($detected_mime_type, $allowed_mime_types, true)) {
                    $error_message = "Please upload a valid JPG, PNG, or WEBP image.";
                } else {
                    $file_extension = "jpg";
                    if ($detected_mime_type === "image/png") $file_extension = "png";
                    if ($detected_mime_type === "image/webp") $file_extension = "webp";
                    try {
                        $random_filename = bin2hex(random_bytes(16)) . "." . $file_extension;
                    } catch (Exception $exception) {
                        $random_filename = uniqid("profile_", true) . "." . $file_extension;
                    }
                    $destination = $upload_directory . $random_filename;
                    if (move_uploaded_file($temporary_file, $destination)) {
                        if (!empty($current_picture_filename)) {
                            $old_file = $upload_directory . $current_picture_filename;
                            if (file_exists($old_file) && is_file($old_file)) unlink($old_file);
                        }
                        $new_profile_picture = $random_filename;
                    } else {
                        $error_message = "Unable to save the uploaded image.";
                    }
                }
            }
        }

        if (empty($error_message)) {
            $country_flags = [
                "India" => "🇮🇳", "China" => "🇨🇳", "United States" => "🇺🇸", "United Kingdom" => "🇬🇧",
                "Japan" => "🇯🇵", "South Korea" => "🇰🇷", "Canada" => "🇨🇦", "Australia" => "🇦🇺",
                "Germany" => "🇩🇪", "France" => "🇫🇷", "Other" => "🌍"
            ];
            $country_flag = $country_flags[$country] ?? "🌍";
            $age = (int)$age;

            $update_stmt = $conn->prepare("UPDATE users SET name=?, age=?, mbti=?, country=?, country_flag=?, hobbies=?, profile_picture=?, native_language=?, target_language=?, proficiency=?, bio=? WHERE id=?");
            if (!$update_stmt) {
                $error_message = "Database error: " . $conn->error;
            } else {
                $update_stmt->bind_param("sisssssssssi", $name, $age, $mbti, $country, $country_flag, $hobbies, $new_profile_picture, $native_language, $target_language, $proficiency, $bio, $user_id);
                if ($update_stmt->execute()) {
                    $success_message = "Your profile was updated successfully!";
                    $_SESSION["user_name"] = $name;
                    $_SESSION["user_email"] = $email;
                    $_SESSION["native_language"] = $native_language;
                    $_SESSION["target_language"] = $target_language;
                    $_SESSION["proficiency"] = $proficiency;
                    $_SESSION["bio"] = $bio;
                    $user["name"]=$name; $user["age"]=$age; $user["mbti"]=$mbti; $user["country"]=$country;
                    $user["country_flag"]=$country_flag; $user["hobbies"]=$hobbies; $user["profile_picture"]=$new_profile_picture;
                    $user["native_language"]=$native_language; $user["target_language"]=$target_language; $user["proficiency"]=$proficiency; $user["bio"]=$bio;
                    $profile_picture = $new_profile_picture;
                } else {
                    $error_message = "Unable to update your profile. Please try again.";
                }
                $update_stmt->close();
            }
        }
    }
}

$display_name = $user["name"] ?? "User";
$initial = strtoupper(substr($display_name, 0, 1));
$country_code = getCountryCode($user["country"] ?? "");
$display_country = $user["country"] ?? "Other";
$hobby_list = !empty($user["hobbies"]) ? array_filter(array_map("trim", explode(",", $user["hobbies"]))) : [];
$display_picture_filename = getPictureFilename($user["profile_picture"] ?? "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | LinguaLink</title>
<style>
:root{--plum:#2e2454;--purple:#6254dc;--purple2:#806ff0;--lav:#f4f1ff;--pink:#ffd8e8;--text:#352b55;--muted:#938aa9;--line:#e9e4f5;--card:#fff;}
*{margin:0;padding:0;box-sizing:border-box}body{font-family:"Segoe UI",Arial,sans-serif;background:#f7f5fc;color:var(--text);min-height:100vh}a{text-decoration:none;color:inherit}
.app{display:flex;min-height:100vh}.sidebar{width:245px;background:linear-gradient(180deg,#2b214d,#3b2b62);color:#fff;padding:24px 16px;position:fixed;left:0;top:0;bottom:0;display:flex;flex-direction:column;z-index:10}.brand{display:flex;align-items:center;gap:11px;padding:5px 10px 28px}.brand-mark{width:42px;height:42px;border-radius:14px;background:var(--pink);color:#4b356d;display:flex;align-items:center;justify-content:center;font-weight:900}.brand-name{font-weight:900;font-size:17px}.brand-sub{font-size:9px;color:#cfc7e8;margin-top:2px}.nav{display:flex;flex-direction:column;gap:5px}.nav a{padding:12px 13px;border-radius:12px;color:#d9d3ec;font-size:12px;font-weight:700;transition:.2s}.nav a:hover,.nav a.active{background:rgba(255,255,255,.12);color:#fff}.nav a.active{box-shadow:inset 3px 0 0 #ffd2e5}.logout{margin-top:auto;padding:12px 13px;color:#d9d3ec;font-size:12px;font-weight:700;border-radius:12px}.logout:hover{background:rgba(255,255,255,.1);color:#fff}.main{margin-left:245px;width:calc(100% - 245px);padding:28px 34px 45px}.topbar{max-width:1180px;margin:0 auto 22px;display:flex;justify-content:space-between;align-items:center;gap:18px}.eyebrow{font-size:11px;font-weight:800;color:#897eaa;text-transform:uppercase;letter-spacing:.12em}.page-title{font-size:28px;font-weight:900;color:#332852;margin-top:4px}.top-actions{display:flex;gap:9px}.top-btn{padding:10px 14px;border-radius:11px;background:#fff;border:1px solid var(--line);font-size:11px;font-weight:800;color:#665b82}.top-btn.primary{background:var(--purple);color:#fff;border-color:var(--purple)}.content{max-width:1180px;margin:0 auto}.hero{background:linear-gradient(120deg,#322657,#6757dc);border-radius:25px;padding:28px 30px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:25px;box-shadow:0 14px 32px rgba(91,79,224,.16);margin-bottom:22px}.hero-copy h2{font-size:24px;margin-bottom:6px}.hero-copy p{font-size:12px;color:#ddd8f7;line-height:1.6;max-width:620px}.hero-pill{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.16);padding:11px 14px;border-radius:15px;font-size:11px;font-weight:800;white-space:nowrap}.layout{display:grid;grid-template-columns:340px 1fr;gap:22px;align-items:start}.card{background:#fff;border:1px solid var(--line);border-radius:22px;box-shadow:0 7px 24px rgba(68,52,120,.045)}.profile-card{padding:26px;text-align:center;position:sticky;top:24px}.avatar{width:126px;height:126px;border-radius:50%;margin:0 auto 15px;background:linear-gradient(135deg,#ffd1e3,#dfd7ff);display:flex;align-items:center;justify-content:center;color:#5a477c;font-size:42px;font-weight:900;border:6px solid #faf8ff;box-shadow:0 8px 24px rgba(90,70,150,.11);overflow:hidden}.avatar img{width:100%;height:100%;object-fit:cover}.profile-name{font-size:22px;font-weight:900;color:#332852}.email{font-size:11px;color:#a097b5;margin-top:5px;word-break:break-word}.country{display:inline-flex;align-items:center;gap:7px;background:#fff1f7;color:#98617e;border-radius:20px;padding:7px 12px;margin-top:13px;font-size:11px;font-weight:800}.flag{width:24px;height:16px;object-fit:cover;border-radius:3px}.divider{height:1px;background:#eeeaf7;margin:22px 0}.mini-title{text-align:left;font-size:12px;font-weight:900;color:#51436e;margin-bottom:10px}.stat{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #f3f0f8;text-align:left}.stat:last-child{border-bottom:0}.stat span:first-child{font-size:10px;color:#9b92b0}.stat span:last-child{font-size:11px;font-weight:800;color:#51436e;text-align:right;word-break:break-word}.hobbies{display:flex;flex-wrap:wrap;gap:7px;margin-top:10px}.tag{background:#f1eeff;color:#6558c9;padding:7px 9px;border-radius:20px;font-size:10px;font-weight:800}.empty-tag{font-size:10px;color:#a39ab8}.form-card{padding:27px}.form-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:23px}.form-title{font-size:21px;font-weight:900;color:#332852}.form-subtitle{font-size:11px;color:#958ca9;line-height:1.6;margin-top:5px}.save-top{background:var(--purple);color:#fff;border:0;border-radius:11px;padding:11px 16px;font-size:11px;font-weight:800;cursor:pointer}.message{padding:12px 14px;border-radius:12px;margin-bottom:18px;font-size:12px;font-weight:700}.success{background:#e5f7ee;color:#317957;border:1px solid #cdebdc}.error{background:#fff0f3;color:#a84d65;border:1px solid #f4d4dc}.form-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:17px}.section{grid-column:1/-1;padding:7px 0 9px;border-bottom:1px solid #eeeaf7;color:#5e51d4;font-size:12px;font-weight:900;margin-top:4px}.group{display:flex;flex-direction:column}.full{grid-column:1/-1}label{font-size:11px;color:#51436e;font-weight:800;margin-bottom:7px}.req{color:#d96d91}input,select,textarea{width:100%;border:1px solid #e1dced;border-radius:11px;padding:11px 12px;background:#fcfbff;color:#40355c;font:inherit;font-size:12px;outline:none;transition:.2s}input:focus,select:focus,textarea:focus{border-color:#8174e9;background:#fff;box-shadow:0 0 0 3px rgba(129,116,233,.1)}input[type=file]{padding:9px;cursor:pointer}input[type=checkbox]{width:auto}.help{font-size:9px;color:#a39ab7;margin-top:5px;line-height:1.5}textarea{min-height:120px;resize:vertical;line-height:1.55}.remove{display:flex;flex-direction:row;align-items:center;gap:7px;margin-top:10px;color:#a84d65}.remove label{margin:0;color:#a84d65;font-size:10px}.actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;margin-top:5px;padding-top:8px}.cancel{padding:11px 17px;border-radius:11px;background:#f0edf8;color:#756a8d;font-size:11px;font-weight:800}.save{padding:11px 20px;border:0;border-radius:11px;background:linear-gradient(135deg,#5b4fe0,#796ce8);color:#fff;font-size:11px;font-weight:800;cursor:pointer;box-shadow:0 7px 16px rgba(91,79,224,.18)}.footer{text-align:center;color:#aaa1bb;font-size:10px;margin-top:20px}.mobile-nav{display:none}
@media(max-width:900px){.sidebar{position:static;width:100%;height:auto;padding:13px 15px;display:block}.app{display:block}.brand{padding:0 5px 12px}.nav{flex-direction:row;overflow-x:auto}.nav a{white-space:nowrap}.logout{display:none}.main{margin-left:0;width:100%;padding:20px}.layout{grid-template-columns:1fr}.profile-card{position:static}.hero{align-items:flex-start;flex-direction:column}.hero-pill{white-space:normal}.topbar{align-items:flex-start}.top-actions{display:none}}
@media(max-width:600px){.main{padding:15px}.page-title{font-size:23px}.hero{padding:22px;border-radius:20px}.hero-copy h2{font-size:20px}.form-card,.profile-card{padding:20px;border-radius:19px}.form-grid{grid-template-columns:1fr}.section,.full,.actions{grid-column:auto}.form-head{display:block}.save-top{display:none}.actions{flex-direction:column-reverse}.save,.cancel{width:100%;text-align:center}.topbar{margin-bottom:15px}.profile-card{text-align:center}}
</style>
</head>
<body>
<div class="app">
<aside class="sidebar">
    <div class="brand"><div class="brand-mark">文</div><div><div class="brand-name">LinguaLink</div><div class="brand-sub">Language • People • Culture</div></div></div>
    <nav class="nav">
        <a href="dashboard.php">⌂ &nbsp; Dashboard</a>
        <a href="partners.php">♧ &nbsp; Find Partners</a>
        <a href="messages.php">◌ &nbsp; Messages</a>
        <a href="connections.php">♡ &nbsp; Connections</a>
        <a href="feed.php">✦ &nbsp; Community</a>
        <a href="my_profile.php" class="active">◉ &nbsp; My Profile</a>
    </nav>
    <a href="logout.php" class="logout">↪ &nbsp; Log out</a>
</aside>
<main class="main">
<div class="topbar"><div><div class="eyebrow">Your space</div><div class="page-title">My Profile</div></div><div class="top-actions"><a class="top-btn" href="dashboard.php">← Dashboard</a><a class="top-btn primary" href="partners.php">Find a Partner</a></div></div>
<div class="content">
<section class="hero"><div class="hero-copy"><h2>Make your profile feel like you ✨</h2><p>Add your languages, interests and a little personality so potential language partners can understand who they are connecting with.</p></div><div class="hero-pill">🌍 Learn together, naturally</div></section>
<div class="layout">
<aside class="card profile-card">
<div class="avatar"><?php if (!empty($display_picture_filename)): ?><img src="uploads/profile_pictures/<?php echo e($display_picture_filename); ?>" alt="Profile picture"><?php else: ?><?php echo e($initial); ?><?php endif; ?></div>
<div class="profile-name"><?php echo e($user["name"]); ?></div><div class="email"><?php echo e($user["email"]); ?></div>
<div class="country"><?php if (!empty($country_code)): ?><img class="flag" src="https://flagcdn.com/w40/<?php echo e($country_code); ?>.png" alt="<?php echo e($display_country); ?> flag"><?php else: ?><span>🌍</span><?php endif; ?><span><?php echo e($display_country); ?></span></div>
<div class="divider"></div><div class="mini-title">Profile snapshot</div>
<div class="stat"><span>Age</span><span><?php echo !empty($user["age"])?e($user["age"])." years":"Not added"; ?></span></div>
<div class="stat"><span>MBTI</span><span><?php echo e($user["mbti"] ?: "Not added"); ?></span></div>
<div class="stat"><span>Native</span><span><?php echo e($user["native_language"] ?: "Not added"); ?></span></div>
<div class="stat"><span>Learning</span><span><?php echo e($user["target_language"] ?: "Not added"); ?></span></div>
<div class="stat"><span>Level</span><span><?php echo e($user["proficiency"] ?: "Not added"); ?></span></div>
<div class="divider"></div><div class="mini-title">Hobbies</div>
<div class="hobbies"><?php if ($hobby_list): foreach ($hobby_list as $hobby): ?><span class="tag"># <?php echo e($hobby); ?></span><?php endforeach; else: ?><span class="empty-tag">Add a few interests to make your profile more personal.</span><?php endif; ?></div>
</aside>
<section class="card form-card">
<div class="form-head"><div><div class="form-title">Edit your information</div><div class="form-subtitle">Keep your profile current so language partners see accurate information.</div></div><button type="submit" form="profile-form" class="save-top">Save Changes ✓</button></div>
<?php if (!empty($success_message)): ?><div class="message success"><?php echo e($success_message); ?></div><?php endif; ?>
<?php if (!empty($error_message)): ?><div class="message error"><?php echo e($error_message); ?></div><?php endif; ?>
<form id="profile-form" method="POST" action="my_profile.php" enctype="multipart/form-data"><div class="form-grid">
<div class="section">Profile picture</div><div class="group full"><label for="profile_picture">Choose a new picture</label><input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/webp"><div class="help">JPG, PNG or WEBP · Maximum 5 MB.</div><?php if (!empty($display_picture_filename)): ?><div class="remove"><input type="checkbox" id="remove_profile_picture" name="remove_profile_picture" value="1"><label for="remove_profile_picture">Remove current profile picture</label></div><?php endif; ?></div>
<div class="section">Personal information</div>
<div class="group full"><label for="name">Full name <span class="req">*</span></label><input type="text" id="name" name="name" value="<?php echo e($name); ?>" maxlength="100" required></div>
<div class="group"><label for="age">Age <span class="req">*</span></label><input type="number" id="age" name="age" value="<?php echo e($age); ?>" min="13" max="100" required></div>
<div class="group"><label for="mbti">MBTI personality</label><select id="mbti" name="mbti"><option value="">Select MBTI</option><?php foreach ($mbti_options as $option): ?><option value="<?php echo e($option); ?>" <?php echo $mbti === $option ? "selected" : ""; ?>><?php echo e($option); ?></option><?php endforeach; ?></select></div>
<div class="group"><label for="country">Country <span class="req">*</span></label><select id="country" name="country" required><option value="">Select country</option><?php foreach ($country_options as $option): ?><option value="<?php echo e($option); ?>" <?php echo $country === $option ? "selected" : ""; ?>><?php echo e($option); ?></option><?php endforeach; ?></select></div>
<div class="group"><label for="hobbies">Hobbies</label><input type="text" id="hobbies" name="hobbies" value="<?php echo e($hobbies); ?>" maxlength="500" placeholder="Reading, music, art"><div class="help">Separate multiple hobbies with commas.</div></div>
<div class="section">Language information</div>
<div class="group"><label for="native_language">Native language <span class="req">*</span></label><input type="text" id="native_language" name="native_language" value="<?php echo e($native_language); ?>" maxlength="100" required></div>
<div class="group"><label for="target_language">Learning language <span class="req">*</span></label><input type="text" id="target_language" name="target_language" value="<?php echo e($target_language); ?>" maxlength="100" required></div>
<div class="group full"><label for="proficiency">Current proficiency <span class="req">*</span></label><select id="proficiency" name="proficiency" required><option value="">Select proficiency</option><?php foreach ($proficiency_options as $option): ?><option value="<?php echo e($option); ?>" <?php echo $proficiency === $option ? "selected" : ""; ?>><?php echo e($option); ?></option><?php endforeach; ?></select></div>
<div class="section">About you</div>
<div class="group full"><label for="bio">Short introduction</label><textarea id="bio" name="bio" maxlength="1000" placeholder="Tell language partners a little about yourself..."><?php echo e($bio); ?></textarea><div class="help">Maximum 1000 characters.</div></div>
<div class="actions"><a href="dashboard.php" class="cancel">Cancel</a><button type="submit" class="save">Save Changes ✓</button></div>
</div></form>
</section>
</div><div class="footer">LinguaLink © 2026 · Learn languages. Make connections. 🌷</div>
</div></main></div>
</body></html>
