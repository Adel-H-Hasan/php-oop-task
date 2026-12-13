<?php
session_start();

class Task
{
    public function __construct(
        public int $id,
        public string $title,
        public bool $complete = false
    ) {}
}

class TaskList
{
    /** @var Task[] */
    private array $tasks;

    public function __construct(array $savedTasks)
    {
        $this->tasks = $savedTasks;
    }

    public function all(): array { return $this->tasks; }

    public function add(string $title): void
    {
        $nextId = empty($this->tasks) ? 1 : max(array_map(fn($task) => $task->id, $this->tasks)) + 1;
        $this->tasks[] = new Task($nextId, $title);
    }

    public function toggle(int $id): void
    {
        foreach ($this->tasks as $task) {
            if ($task->id === $id) { $task->complete = !$task->complete; return; }
        }
    }

    public function delete(int $id): void
    {
        $this->tasks = array_values(array_filter($this->tasks, fn($task) => $task->id !== $id));
    }
}

$_SESSION['tasks'] ??= [new Task(1, 'Read the assignment'), new Task(2, 'Build a small PHP page')];
$list = new TaskList($_SESSION['tasks']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        if ($title !== '') $list->add($title);
    } elseif ($action === 'toggle') { $list->toggle($id); }
    elseif ($action === 'delete') { $list->delete($id); }
    $_SESSION['tasks'] = $list->all();
    header('Location: index.php'); exit;
}
function h(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>OOP task list</title><style>body{font:16px Arial;max-width:700px;margin:40px auto;padding:0 16px;color:#243042}.row{display:flex;align-items:center;gap:12px;border-bottom:1px solid #ddd;padding:12px 0}.row span{flex:1}.done{text-decoration:line-through;color:#718096}button,input{padding:9px;border:1px solid #aaa;border-radius:5px}button{cursor:pointer}</style></head>
<body><h1>My Task List</h1><p>The <code>Task</code> class stores one task. <code>TaskList</code> adds, changes, and removes tasks.</p>
<form method="post"><input type="hidden" name="action" value="add"><label for="title">New task</label> <input id="title" name="title" required> <button>Add task</button></form>
<?php foreach ($list->all() as $task): ?><div class="row"><span class="<?= $task->complete ? 'done' : '' ?>"><?= h($task->title) ?></span><form method="post"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $task->id ?>"><button><?= $task->complete ? 'Undo' : 'Complete' ?></button></form><form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $task->id ?>"><button>Delete</button></form></div><?php endforeach; ?>
</body></html>
