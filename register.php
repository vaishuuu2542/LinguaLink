
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: register.php
 * Purpose: Registration interface and/or registration workflow.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
$message = $_GET['message'] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | LinguaLink</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #F5F4FF, #FFE8F1);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .container {
            width: 100%;
            max-width: 560px;
            background: white;
            padding: 35px;
            border-radius: 24px;
            box-shadow: 0 8px 35px rgba(46, 37, 96, 0.12);
        }

        .logo {
            text-align: center;
            color: #2E2560;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 28px;
            font-size: 14px;
        }

        .section-title {
            color: #5B4FE0;
            font-size: 18px;
            margin: 25px 0 15px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
        }

        .message {
            background: #ffe8e8;
            color: #b42318;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 14px;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            color: #2E2560;
            font-weight: bold;
            margin-bottom: 7px;
            font-size: 14px;
        }

        .optional {
            color: #888;
            font-size: 12px;
            font-weight: normal;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            background: #fff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #5B4FE0;
            box-shadow: 0 0 0 3px rgba(91, 79, 224, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .helper-text {
            color: #888;
            font-size: 12px;
            margin-top: 6px;
            line-height: 1.4;
        }

        .button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #5B4FE0, #7B6FF0);
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 12px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .button:hover {
            background: linear-gradient(135deg, #2E2560, #5B4FE0);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(91, 79, 224, 0.25);
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
            color: #777;
            font-size: 14px;
        }

        .login-link a {
            color: #5B4FE0;
            font-weight: bold;
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 520px) {
            body {
                padding: 15px;
            }

            .container {
                padding: 25px 20px;
                border-radius: 18px;
            }

            .logo {
                font-size: 28px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="logo">LinguaLink</div>

        <p class="subtitle">
            Connect. Learn. Communicate.
        </p>

        <?php if (!empty($message)): ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form action="register_process.php" method="POST">

            <!-- BASIC INFORMATION -->

            <h3 class="section-title">Basic Information</h3>

            <div class="form-group">

                <label for="name">Full Name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your full name"
                    maxlength="100"
                    required
                >

            </div>

            <div class="form-row">

                <div class="form-group">

                    <label for="age">Age</label>

                    <input
                        type="number"
                        id="age"
                        name="age"
                        placeholder="Your age"
                        min="13"
                        max="100"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="mbti">
                        MBTI
                        <span class="optional">(Optional)</span>
                    </label>

                    <select id="mbti" name="mbti">

                        <option value="">Prefer not to say</option>

                        <option value="INTJ">INTJ</option>
                        <option value="INTP">INTP</option>
                        <option value="ENTJ">ENTJ</option>
                        <option value="ENTP">ENTP</option>

                        <option value="INFJ">INFJ</option>
                        <option value="INFP">INFP</option>
                        <option value="ENFJ">ENFJ</option>
                        <option value="ENFP">ENFP</option>

                        <option value="ISTJ">ISTJ</option>
                        <option value="ISFJ">ISFJ</option>
                        <option value="ESTJ">ESTJ</option>
                        <option value="ESFJ">ESFJ</option>

                        <option value="ISTP">ISTP</option>
                        <option value="ISFP">ISFP</option>
                        <option value="ESTP">ESTP</option>
                        <option value="ESFP">ESFP</option>

                    </select>

                </div>

            </div>

            <div class="form-group">

                <label for="country">Country</label>

                <select id="country" name="country" required>

                    <option value="">Select your country</option>

                    <option value="India">🇮🇳 India</option>
                    <option value="China">🇨🇳 China</option>
                    <option value="United States">🇺🇸 United States</option>
                    <option value="United Kingdom">🇬🇧 United Kingdom</option>
                    <option value="Japan">🇯🇵 Japan</option>
                    <option value="South Korea">🇰🇷 South Korea</option>
                    <option value="Canada">🇨🇦 Canada</option>
                    <option value="Australia">🇦🇺 Australia</option>
                    <option value="Germany">🇩🇪 Germany</option>
                    <option value="France">🇫🇷 France</option>
                    <option value="Other">🌍 Other</option>

                </select>

            </div>

            <div class="form-group">

                <label for="hobbies">
                    Hobbies and Interests
                    <span class="optional">(Optional)</span>
                </label>

                <input
                    type="text"
                    id="hobbies"
                    name="hobbies"
                    placeholder="Reading, music, photography..."
                    maxlength="500"
                >

                <p class="helper-text">
                    Separate multiple hobbies with commas.
                </p>

            </div>

            <!-- ACCOUNT INFORMATION -->

            <h3 class="section-title">Account Information</h3>

            <div class="form-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    maxlength="150"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create a password"
                    minlength="8"
                    required
                >

                <p class="helper-text">
                    Password must contain at least 8 characters.
                </p>

            </div>

            <div class="form-group">

                <label for="confirm_password">Confirm Password</label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Re-enter your password"
                    minlength="8"
                    required
                >

            </div>

            <!-- LANGUAGE INFORMATION -->

            <h3 class="section-title">Language Profile</h3>

            <div class="form-group">

                <label for="native_language">Native Language</label>

                <select
                    id="native_language"
                    name="native_language"
                    required
                >

                    <option value="">Select your native language</option>

                    <option value="Hindi">Hindi</option>
                    <option value="Marathi">Marathi</option>
                    <option value="English">English</option>
                    <option value="Chinese">Chinese</option>
                    <option value="Spanish">Spanish</option>
                    <option value="French">French</option>
                    <option value="Japanese">Japanese</option>
                    <option value="Korean">Korean</option>
                    <option value="Other">Other</option>

                </select>

            </div>

            <div class="form-group">

                <label for="target_language">
                    Language You Want to Learn
                </label>

                <select
                    id="target_language"
                    name="target_language"
                    required
                >

                    <option value="">Select a language</option>

                    <option value="English">English</option>
                    <option value="Hindi">Hindi</option>
                    <option value="Marathi">Marathi</option>
                    <option value="Chinese">Chinese</option>
                    <option value="Spanish">Spanish</option>
                    <option value="French">French</option>
                    <option value="Japanese">Japanese</option>
                    <option value="Korean">Korean</option>
                    <option value="German">German</option>
                    <option value="Other">Other</option>

                </select>

            </div>

            <div class="form-group">

                <label for="proficiency">Language Proficiency</label>

                <select id="proficiency" name="proficiency">

                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>

                </select>

            </div>

            <!-- INTRODUCTION -->

            <h3 class="section-title">About You</h3>

            <div class="form-group">

                <label for="bio">
                    Short Introduction
                    <span class="optional">(Optional)</span>
                </label>

                <textarea
                    id="bio"
                    name="bio"
                    maxlength="1000"
                    placeholder="Tell other language learners a little about yourself..."
                ></textarea>

                <p class="helper-text">
                    Introduce yourself, describe your interests, or explain
                    why you are learning a language.
                </p>

            </div>

            <button type="submit" class="button">
                Create Account
            </button>

        </form>

        <p class="login-link">

            Already have an account?

            <a href="login.php">Login</a>

        </p>

    </div>

</body>

</html>