<?php
$pageTitle = 'Edit Student - CCMS';

require_once 'auth.php';
requireRole(['admin']);

$id = (int)($_GET['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| GET STUDENT DATA
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare("
    SELECT * 
    FROM students 
    WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    header("Location: students.php");
    exit();

}

$student = $result->fetch_assoc();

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

/*
|--------------------------------------------------------------------------
| GET CURRENT PARENT NAME
|--------------------------------------------------------------------------
*/

$currentParentName = '';

if (!empty($student['parent_id'])) {

    $parentStmt = $conn->prepare("
        SELECT full_name
        FROM users
        WHERE id = ?
    ");

    $parentStmt->bind_param("i", $student['parent_id']);
    $parentStmt->execute();

    $parentResult = $parentStmt->get_result();

    if ($parentResult->num_rows > 0) {
        $currentParentName = $parentResult->fetch_assoc()['full_name'];
    }
}

/*
|--------------------------------------------------------------------------
| GET CURRENT TEACHER NAME
|--------------------------------------------------------------------------
*/

$currentTeacherName = '';

if (!empty($student['teacher_id'])) {

    $teacherStmt = $conn->prepare("
        SELECT full_name
        FROM users
        WHERE id = ?
    ");

    $teacherStmt->bind_param("i", $student['teacher_id']);
    $teacherStmt->execute();

    $teacherResult = $teacherStmt->get_result();

    if ($teacherResult->num_rows > 0) {
        $currentTeacherName = $teacherResult->fetch_assoc()['full_name'];
    }
}

/*
|--------------------------------------------------------------------------
| UPDATE PROCESS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $student_id = trim($_POST['student_id']);
    $full_name = trim($_POST['full_name']);
    $grade_section = trim($_POST['grade_section']);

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
    | UPDATE STUDENT
    |--------------------------------------------------------------------------
    */

    if (!isset($error)) {

        $stmt = $conn->prepare("
            UPDATE students
            SET
                student_id = ?,
                full_name = ?,
                grade_section = ?,
                parent_id = ?,
                teacher_id = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "sssiii",
            $student_id,
            $full_name,
            $grade_section,
            $parent_id,
            $teacher_id,
            $id
        );

        if ($stmt->execute()) {

            header("Location: students.php?msg=updated");
            exit();

        } else {

            $error = "Error updating student: " . $conn->error;

        }
    }
}

require_once 'header.php';
?>

<div class="row justify-content-center">

    <div class="col-lg-8">

        <div class="card shadow-sm border-0">

            <div class="card-header bg-white py-3">

                <h4 class="fw-bold mb-0">
                    <i class="bi bi-pencil-square me-2 text-warning"></i>
                    Edit Student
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
                                value="<?php echo htmlspecialchars($student['student_id']); ?>"
                                required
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
                                value="<?php echo htmlspecialchars($student['full_name']); ?>"
                                required
                            >

                        </div>

                        <!-- GRADE -->
                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Grade & Section
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="grade_section"
                                value="<?php echo htmlspecialchars($student['grade_section']); ?>"
                                required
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
                                value="<?php echo htmlspecialchars($currentParentName); ?>"
                                placeholder="Type parent name..."
                                autocomplete="off"
                            >

                            <!-- Hidden Parent ID -->
                            <input
                                type="hidden"
                                name="parent_id"
                                id="parent_id"
                                value="<?php echo htmlspecialchars($student['parent_id']); ?>"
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
                                value="<?php echo htmlspecialchars($currentTeacherName); ?>"
                                placeholder="Type teacher name..."
                                autocomplete="off"
                            >

                            <!-- Hidden Teacher ID -->
                            <input
                                type="hidden"
                                name="teacher_id"
                                id="teacher_id"
                                value="<?php echo htmlspecialchars($student['teacher_id']); ?>"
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

                        <button type="submit" class="btn btn-warning">

                            <i class="bi bi-save me-2"></i>
                            Update Student

                        </button>

                        <a href="students.php"
                           class="btn btn-outline-secondary ms-2">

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