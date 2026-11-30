<?php
$pageTitle = 'Add Student - CCMS';

require_once 'auth.php';
requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $student_id = trim($_POST['student_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $grade_section = trim($_POST['grade_section'] ?? '');

    $parent_id = !empty($_POST['parent_id'])
        ? (int) $_POST['parent_id']
        : null;

    $teacher_id = !empty($_POST['teacher_id'])
        ? (int) $_POST['teacher_id']
        : null;

    /*
    |--------------------------------------------------------------------------
    | VALIDATE PARENT
    |--------------------------------------------------------------------------
    */

    if ($parent_id !== null) {

        $checkParent = $conn->prepare("
            SELECT id
            FROM users
            WHERE id = ? AND role = 'parent'
        ");

        $checkParent->bind_param("i", $parent_id);
        $checkParent->execute();

        $parentResult = $checkParent->get_result();

        if ($parentResult->num_rows == 0) {
            $error = "Selected parent does not exist.";
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE TEACHER
    |--------------------------------------------------------------------------
    */

    if (!isset($error) && $teacher_id !== null) {

        $checkTeacher = $conn->prepare("
            SELECT id
            FROM users
            WHERE id = ? AND role = 'teacher'
        ");

        $checkTeacher->bind_param("i", $teacher_id);
        $checkTeacher->execute();

        $teacherResult = $checkTeacher->get_result();

        if ($teacherResult->num_rows == 0) {
            $error = "Selected teacher does not exist.";
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT STUDENT
    |--------------------------------------------------------------------------
    */

    if (!isset($error)) {

        $stmt = $conn->prepare("
            INSERT INTO students
            (
                student_id,
                full_name,
                grade_section,
                qr_code,
                parent_id,
                teacher_id
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssii",
            $student_id,
            $full_name,
            $grade_section,
            $student_id,
            $parent_id,
            $teacher_id
        );

        if ($stmt->execute()) {

            /*
            |--------------------------------------------------------------------------
            | GENERATE QR CODE
            |--------------------------------------------------------------------------
            */

            $qrUrl = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl="
                . urlencode($student_id);

            $qrImage = file_get_contents($qrUrl);

            // Create images folder if not existing
            if (!is_dir("images")) {
                mkdir("images", 0777, true);
            }

            file_put_contents(
                "images/qr_" . $student_id . ".png",
                $qrImage
            );

            header("Location: students.php?msg=added");
            exit();

        } else {

            $error = "Error adding student: " . $conn->error;

        }
    }
}

/*
|--------------------------------------------------------------------------
| LOAD PARENTS
|--------------------------------------------------------------------------
*/

$parents = $conn->query("
    SELECT id, full_name
    FROM users
    WHERE role = 'parent'
    ORDER BY full_name ASC
");

/*
|--------------------------------------------------------------------------
| LOAD TEACHERS
|--------------------------------------------------------------------------
*/

$teachers = $conn->query("
    SELECT id, full_name
    FROM users
    WHERE role = 'teacher'
    ORDER BY full_name ASC
");

require_once 'header.php';
?>

<div class="row justify-content-center">

    <div class="col-lg-8">

        <div class="card shadow-sm border-0">

            <div class="card-header bg-white py-3">

                <h4 class="fw-bold mb-0">
                    <i class="bi bi-person-plus me-2 text-primary"></i>
                    Add New Student
                </h4>

            </div>

            <div class="card-body">

                <?php if (isset($error)) echo showAlert($error, 'error'); ?>

                <form method="POST">

                    <div class="row g-3">

                        <!-- STUDENT ID -->
                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Student ID
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="student_id"
                                required
                                placeholder="e.g., 2026-0001"
                            >

                        </div>

                        <!-- FULL NAME -->
                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Full Name
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="full_name"
                                required
                                placeholder="Last Name, First Name M."
                            >

                        </div>

                        <!-- GRADE SECTION -->
                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Grade & Section
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="grade_section"
                                required
                                placeholder="e.g., Grade 10-A"
                            >

                        </div>

                        <!-- PARENT -->
                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Parent
                            </label>

                            <!-- Typable Parent -->
                            <input
                                type="text"
                                class="form-control"
                                list="parentsList"
                                id="parent_name"
                                placeholder="Type parent name..."
                                autocomplete="off"
                            >

                            <!-- Hidden Parent ID -->
                            <input
                                type="hidden"
                                name="parent_id"
                                id="parent_id"
                            >

                            <!-- Parent Suggestions -->
                            <datalist id="parentsList">

                                <?php while ($p = $parents->fetch_assoc()): ?>

                                    <option
                                        data-id="<?php echo $p['id']; ?>"
                                        value="<?php echo htmlspecialchars($p['full_name']); ?>">
                                    </option>

                                <?php endwhile; ?>

                            </datalist>

                        </div>

                        <!-- TEACHER -->
                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Teacher
                            </label>

                            <!-- Typable Teacher -->
                            <input
                                type="text"
                                class="form-control"
                                list="teachersList"
                                id="teacher_name"
                                placeholder="Type teacher name..."
                                autocomplete="off"
                            >

                            <!-- Hidden Teacher ID -->
                            <input
                                type="hidden"
                                name="teacher_id"
                                id="teacher_id"
                            >

                            <!-- Teacher Suggestions -->
                            <datalist id="teachersList">

                                <?php while ($t = $teachers->fetch_assoc()): ?>

                                    <option
                                        data-id="<?php echo $t['id']; ?>"
                                        value="<?php echo htmlspecialchars($t['full_name']); ?>">
                                    </option>

                                <?php endwhile; ?>

                            </datalist>

                        </div>

                    </div>

                    <!-- BUTTONS -->
                    <div class="mt-4">

                        <button type="submit" class="btn btn-primary">

                            <i class="bi bi-check-lg me-2"></i>
                            Add Student

                        </button>

                        <a href="students.php" class="btn btn-outline-secondary ms-2">
                            Cancel
                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- JAVASCRIPT -->
<script>

/*
|--------------------------------------------------------------------------
| PARENT SEARCH
|--------------------------------------------------------------------------
*/

const parentInput = document.getElementById('parent_name');
const parentIdInput = document.getElementById('parent_id');

parentInput.addEventListener('input', function () {

    let input = this.value;
    let options = document.querySelectorAll('#parentsList option');

    parentIdInput.value = '';

    options.forEach(option => {

        if (option.value === input) {
            parentIdInput.value = option.dataset.id;
        }

    });

});

/*
|--------------------------------------------------------------------------
| TEACHER SEARCH
|--------------------------------------------------------------------------
*/

const teacherInput = document.getElementById('teacher_name');
const teacherIdInput = document.getElementById('teacher_id');

teacherInput.addEventListener('input', function () {

    let input = this.value;
    let options = document.querySelectorAll('#teachersList option');

    teacherIdInput.value = '';

    options.forEach(option => {

        if (option.value === input) {
            teacherIdInput.value = option.dataset.id;
        }

    });

});

/*
|--------------------------------------------------------------------------
| FORM VALIDATION
|--------------------------------------------------------------------------
*/

document.querySelector('form').addEventListener('submit', function(e) {

    // Parent Validation
    if (
        parentInput.value.trim() !== '' &&
        parentIdInput.value === ''
    ) {

        e.preventDefault();

        alert(
            'Parent not found. Please select an existing parent.'
        );

        parentInput.focus();

        return;
    }

    // Teacher Validation
    if (
        teacherInput.value.trim() !== '' &&
        teacherIdInput.value === ''
    ) {

        e.preventDefault();

        alert(
            'Teacher not found. Please select an existing teacher.'
        );

        teacherInput.focus();

        return;
    }

});

</script>

<?php require_once 'footer.php'; ?>