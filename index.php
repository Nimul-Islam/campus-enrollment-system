<?php
include('db.php');
$message = "";
$messageType = "";

// স্টুডেন্ট এনরোলমেন্ট রিকোয়েস্ট সাবমিট করলে
if (isset($_POST['apply_enrollment'])) {
    $student_code = trim($_POST['student_code']);
    $student_name = trim($_POST['name']);
    $course_id = intval($_POST['course_id']);

    if (!empty($student_code) && !empty($student_name) && !empty($course_id)) {
        // ১. স্টুডেন্ট আগে থেকে আছে কিনা চেক করা (student_code দিয়ে)
        $check_student = mysqli_query($conn, "SELECT student_id, name FROM Students WHERE student_code = '$student_code'");

        if (mysqli_num_rows($check_student) > 0) {
            $student_data = mysqli_fetch_assoc($check_student);
            $student_id = $student_data['student_id'];

            // যদি বিদ্যমান স্টুডেন্ট আইডি দিয়ে নতুন নাম ইনপুট দেওয়া হয়, তবে ডাটাবেজে স্টুডেন্টের নাম আপডেট হবে
            if ($student_data['name'] !== $student_name) {
                mysqli_query($conn, "UPDATE Students SET name = '$student_name' WHERE student_id = '$student_id'");
            }
        } else {
            // নতুন Student ID / Code হলে নতুন রেকর্ড যুক্ত হবে
            mysqli_query($conn, "INSERT INTO Students (student_code, name) VALUES ('$student_code', '$student_name')");
            $student_id = mysqli_insert_id($conn);
        }

        // ২. এই কোর্সে ইতিমধ্যে আবেদন করা হয়েছে কিনা চেক করা
        $check_enrollment = mysqli_query($conn, "SELECT * FROM Enrollments WHERE student_id = '$student_id' AND course_id = '$course_id'");

        if (mysqli_num_rows($check_enrollment) > 0) {
            $message = "You have already applied or enrolled in this course!";
            $messageType = "error";
        } else {
            $sql_enroll = "INSERT INTO Enrollments (student_id, course_id, status) VALUES ('$student_id', '$course_id', 'Pending')";
            if (mysqli_query($conn, $sql_enroll)) {
                $message = "Enrollment request submitted! Awaiting Admin confirmation.";
                $messageType = "success";
            } else {
                $message = "Error: " . mysqli_error($conn);
                $messageType = "error";
            }
        }
    } else {
        $message = "Please fill in all the required fields.";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Portal - Course Enrollment</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <div class="logo">🎓 CampusEnroll</div>
        <div class="nav-links">
            <a href="index.php" class="active">Student Portal</a>
            <a href="admin.php">Admin Panel</a>
        </div>
    </nav>

    <div class="container">

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Enrollment Form -->
        <div class="card">
            <h2 class="card-title">📝 Apply for Course Enrollment</h2>
            <form method="POST" action="index.php">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="student_code">Student ID / Roll No:</label>
                        <input type="text" name="student_code" id="student_code" placeholder="e.g. S-106" required>
                    </div>

                    <div class="form-group">
                        <label for="name">Full Name:</label>
                        <input type="text" name="name" id="name" placeholder="e.g. Tanvir Hasan" required>
                    </div>

                    <div class="form-group">
                        <label for="course_id">Select Course:</label>
                        <select name="course_id" id="course_id" required>
                            <option value="">-- Choose Course --</option>
                            <?php
                            $course_res = mysqli_query($conn, "SELECT * FROM Courses ORDER BY course_name ASC");
                            while ($c = mysqli_fetch_assoc($course_res)) {
                                echo "<option value='{$c['course_id']}'>{$c['course_code']} - {$c['course_name']} ({$c['credits']} Credits)</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="apply_enrollment" class="btn btn-primary">Submit Application</button>
            </form>
        </div>

        <!-- Confirmed Students Dashboard Table (JOIN Query) -->
        <div class="card">
            <h2 class="card-title">✅ Confirmed Enrolled Students (Public Dashboard)</h2>
            <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 15px;">
                * Only enrollments confirmed by the administration are displayed here.
            </p>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // ৩টি টেবিল JOIN কুয়েরি (Students, Courses, Enrollments)
                        $join_sql = "SELECT
                                        e.enroll_id,
                                        s.student_code,
                                        s.name AS student_name,
                                        c.course_code,
                                        c.course_name,
                                        c.credits,
                                        e.status
                                     FROM Enrollments e
                                     JOIN Students s ON e.student_id = s.student_id
                                     JOIN Courses c ON e.course_id = c.course_id
                                     WHERE e.status = 'Confirmed'
                                     ORDER BY e.enroll_id DESC";

                        $result = mysqli_query($conn, $join_sql);

                        if (mysqli_num_rows($result) > 0) {
                            $serial = 1;
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo "<tr>
                                    <td>{$serial}</td>
                                    <td><strong>{$row['student_code']}</strong></td>
                                    <td>{$row['student_name']}</td>
                                    <td>{$row['course_code']}</td>
                                    <td>{$row['course_name']}</td>
                                    <td>{$row['credits']}</td>
                                    <td><span class='badge badge-confirmed'>{$row['status']}</span></td>
                                </tr>";
                                $serial++;
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center;'>No confirmed enrollments found yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>