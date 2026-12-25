<?php
// XSS対策：画面に出力する値は必ずこの関数を通す
function h($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// メッセージの字数上限
const MESSAGE_MAX_LENGTH = 200;

// 入力値と エラーメッセージの初期化
$name    = '';
$email   = '';
$subject = '';
$message = '';
$errors  = [];
$isSuccess = false;

// フォームが送信されたときだけ処理する
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 前後の空白を取り除いて受け取る（未送信でもエラーにならないよう ?? '' を付ける）
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // --- バリデーション ---
    if ($name === '') {
        $errors['name'] = '名前を入力してください。';
    }

    if ($email === '') {
        $errors['email'] = 'メールアドレスを入力してください。';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'メールアドレスの形式が正しくありません。';
    }

    if ($subject === '') {
        $errors['subject'] = '件名を入力してください。';
    }

    if ($message === '') {
        $errors['message'] = 'メッセージを入力してください。';
    } elseif (iconv_strlen(str_replace("\r\n", "\n", $message), 'UTF-8') > MESSAGE_MAX_LENGTH) {
        // 改行は \r\n で送られてくるため、1文字として数えるよう \n にそろえている
        $errors['message'] = '字数上限を超えています';
    }

    // エラーが1つもなければ送信成功
    if (empty($errors)) {
        $isSuccess = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>お問い合わせフォーム</title>
<style>
  body { font-family: sans-serif; padding: 24px; max-width: 560px; margin: 0 auto; color: #333; }
  h1 { font-size: 24px; }
  label { display: block; margin-bottom: 4px; font-weight: bold; }
  .required { color: #d33; font-size: 12px; margin-left: 4px; }
  input, textarea { width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
  .field { margin-bottom: 18px; }
  .field.has-error input, .field.has-error textarea { border-color: #d33; background: #fff5f5; }
  .error { color: #d33; font-size: 13px; margin: 4px 0 0; }
  .error-summary { background: #fff0f0; border: 1px solid #f5c2c2; color: #a00; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; }
  button, .button { display: inline-block; padding: 10px 24px; font-size: 14px; cursor: pointer; background: #2563eb; color: #fff; border: none; border-radius: 4px; text-decoration: none; }
  .confirm { background: #f0f4ff; padding: 20px; border-radius: 6px; }
  .confirm dt { font-weight: bold; margin-top: 12px; }
  .confirm dt:first-child { margin-top: 0; }
  .confirm dd { margin: 4px 0 0; white-space: pre-wrap; word-break: break-all; }
</style>
</head>
<body>

<?php if ($isSuccess): ?>
  <!-- ===== 確認画面（送信成功時） ===== -->
  <h1>送信内容の確認</h1>
  <p>以下の内容で受け付けました。</p>

  <dl class="confirm">
    <dt>名前</dt>
    <dd><?= h($name) ?></dd>

    <dt>メールアドレス</dt>
    <dd><?= h($email) ?></dd>

    <dt>件名</dt>
    <dd><?= h($subject) ?></dd>

    <dt>メッセージ</dt>
    <dd><?= h($message) ?></dd>
  </dl>

  <p><a class="button" href="<?= h($_SERVER['SCRIPT_NAME']) ?>">フォームに戻る</a></p>

<?php else: ?>
  <!-- ===== 入力画面 ===== -->
  <h1>お問い合わせフォーム</h1>

  <?php if (!empty($errors)): ?>
    <div class="error-summary">入力内容にエラーがあります。各項目をご確認ください。</div>
  <?php endif; ?>

  <!-- novalidate：ブラウザ側のチェックを止めて、PHP側のバリデーションを確認できるようにする -->
  <form method="POST" novalidate>
    <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
      <label for="name">名前<span class="required">必須</span></label>
      <input type="text" id="name" name="name" value="<?= h($name) ?>" placeholder="山田太郎">
      <?php if (isset($errors['name'])): ?><p class="error"><?= h($errors['name']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
      <label for="email">メールアドレス<span class="required">必須</span></label>
      <input type="email" id="email" name="email" value="<?= h($email) ?>" placeholder="taro@example.com">
      <?php if (isset($errors['email'])): ?><p class="error"><?= h($errors['email']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['subject']) ? ' has-error' : '' ?>">
      <label for="subject">件名<span class="required">必須</span></label>
      <input type="text" id="subject" name="subject" value="<?= h($subject) ?>" placeholder="お問い合わせの件名">
      <?php if (isset($errors['subject'])): ?><p class="error"><?= h($errors['subject']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['message']) ? ' has-error' : '' ?>">
      <label for="message">メッセージ<span class="required">必須</span></label>
      <textarea id="message" name="message" rows="6" placeholder="お問い合わせ内容をご記入ください"><?= h($message) ?></textarea>
      <?php if (isset($errors['message'])): ?><p class="error"><?= h($errors['message']) ?></p><?php endif; ?>
    </div>

    <button type="submit">送信する</button>
  </form>
<?php endif; ?>

</body>
</html>
