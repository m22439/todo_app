<?php
// エラーハンドリング
ini_set('display_errors', 1);
error_reporting(E_ALL);

// データベースファイルのパス
$dbPath = __DIR__ . '/todos.sqlite3';

// データベース接続関数
function getDb() {
    global $dbPath;
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // テーブル作成
    $pdo->exec("CREATE TABLE IF NOT EXISTS todos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        task TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    return $pdo;
}

$pdo = getDb();
$error = '';
$success = '';

// POSTリクエストの処理（追加・削除）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $task = trim($_POST['task'] ?? '');
        
        // バリデーション
        if (mb_strlen($task, 'UTF-8') === 0) {
            $error = 'Todoを入力してください。';
        } elseif (mb_strlen($task, 'UTF-8') > 100) {
            $error = 'Todoは100文字以内で入力してください。';
        } else {
            // 件数チェック
            $stmt = $pdo->query("SELECT COUNT(id) FROM todos");
            $count = $stmt->fetchColumn();
            
            if ($count >= 5) {
                $error = 'Todoは最大5件までしか登録できません。完了したTodoを削除してください。';
            } else {
                // 追加処理
                $stmt = $pdo->prepare("INSERT INTO todos (task) VALUES (:task)");
                $stmt->bindValue(':task', $task, PDO::PARAM_STR);
                $stmt->execute();
                
                // リダイレクトで二重送信防止
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit;
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM todos WHERE id = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            
            // リダイレクト
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}

// 一覧取得
$stmt = $pdo->query("SELECT * FROM todos ORDER BY created_at DESC");
$todos = $stmt->fetchAll();
$todoCount = count($todos);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Todo</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --bg-color: #F3F4F6;
            --card-bg: #FFFFFF;
            --text-main: #111827;
            --text-muted: #6B7280;
            --danger: #EF4444;
            --danger-hover: #DC2626;
            --border: #E5E7EB;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            background-color: var(--card-bg);
            width: 100%;
            max-width: 500px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 32px;
            overflow: hidden;
        }
        h1 {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-main);
            text-align: center;
        }
        .subtitle {
            text-align: center;
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 24px;
        }
        .error-msg {
            background-color: #FEE2E2;
            color: #991B1B;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #F87171;
        }
        .add-form {
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
        }
        .task-input {
            flex-grow: 1;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            outline: none;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .task-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        .task-input:disabled {
            background-color: #F3F4F6;
            cursor: not-allowed;
        }
        .add-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0 20px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease;
        }
        .add-btn:hover:not(:disabled) {
            background-color: var(--primary-hover);
        }
        .add-btn:active:not(:disabled) {
            transform: scale(0.98);
        }
        .add-btn:disabled {
            background-color: #9CA3AF;
            cursor: not-allowed;
        }
        .todo-list {
            list-style: none;
        }
        .todo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background-color: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            margin-bottom: 12px;
            transition: all 0.2s ease;
            animation: slideIn 0.3s ease;
        }
        .todo-item:hover {
            border-color: #D1D5DB;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
            transform: translateY(-1px);
        }
        .todo-item:last-child {
            margin-bottom: 0;
        }
        .todo-text {
            word-break: break-all;
            padding-right: 16px;
            line-height: 1.5;
            font-size: 15px;
        }
        .delete-form {
            flex-shrink: 0;
        }
        .delete-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 8px;
            border-radius: 6px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .delete-btn:hover {
            color: var(--danger);
            background-color: #FEE2E2;
        }
        .empty-state {
            text-align: center;
            color: var(--text-muted);
            padding: 32px 0;
            font-size: 15px;
        }
        .status-text {
            font-size: 13px;
            color: var(--text-muted);
            text-align: right;
            margin-bottom: 8px;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="container">
    <h1>My Tasks</h1>
    <p class="subtitle">優先度の高いタスク（最大5件）に集中しましょう。</p>

    <?php if ($error): ?>
        <div class="error-msg"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="status-text">
        <?php echo $todoCount; ?> / 5 件
    </div>

    <form class="add-form" method="POST" action="">
        <input type="hidden" name="action" value="add">
        <input type="text" name="task" class="task-input" placeholder="何をしますか？" 
               maxlength="100" autocomplete="off" <?php echo ($todoCount >= 5) ? 'disabled' : ''; ?> required>
        <button type="submit" class="add-btn" <?php echo ($todoCount >= 5) ? 'disabled' : ''; ?>>追加</button>
    </form>

    <?php if ($todoCount === 0): ?>
        <div class="empty-state">
            <p>タスクはありません。新しく追加してください。</p>
        </div>
    <?php else: ?>
        <ul class="todo-list">
            <?php foreach ($todos as $todo): ?>
                <li class="todo-item">
                    <span class="todo-text"><?php echo nl2br(htmlspecialchars($todo['task'], ENT_QUOTES, 'UTF-8')); ?></span>
                    <form class="delete-form" method="POST" action="">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo (int)$todo['id']; ?>">
                        <button type="submit" class="delete-btn" aria-label="削除">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"></path>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                <line x1="14" y1="11" x2="14" y2="17"></line>
                            </svg>
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

</body>
</html>
