<?php
  include('db.php');
  $message = "";
  $messageType = "";

  // ১. নতুন কোর্স যোগ করা
  if (isset($_POST['add_course'])) {
      $code = strtoupper(trim($_POST['course_code']));
      $name = trim($_POST['course_name']);
      $credits = intval($_POST['credits']);

      if (!empty($code) && !empty($name) && $credits > 0) {
          $check_c = mysqli_query($conn, "SELECT * FROM Courses WHERE course_code = '$code'");
          if (mysqli_num_rows($check_c) > 0) {
              $message = "Course code already exists!";
              $messageType = "error";
          } else {
              $sql = "INSERT INTO Courses (course_code, course_name, credits) VALUES ('$code', '$name', $credits)";
              if (mysqli_query($conn, $sql)) {
                  $message = "Course added successfully!";
                  $messageType = "success";
              }
          }
      }
  }

  // ২. কোর্স ডিলিট করা
  if (isset($_GET['delete_course'])) {
      $c_id = intval($_GET['delete_course']);
      mysqli_query($conn, "DELETE FROM Courses WHERE course_id = $c_id");
      header("Location: admin.php?msg=Course+Deleted");
      exit();
  }

  // ৩. এনরোলমেন্ট কনফার্ম বা রিজেক্ট করা
  if (isset($_GET['action']) && isset($_GET['enroll_id'])) {
      $enroll_id = intval($_GET['enroll_id']);
      $action = $_GET['action'];

      if ($action === 'confirm') {
          mysqli_query($conn, "UPDATE Enrollments SET status = 'Confirmed' WHERE enroll_id = $enroll_id");
          $message = "Enrollment confirmed successfully!";
          $messageType = "success";
      } elseif ($action === 'reject') {
          mysqli_query($conn, "UPDATE Enrollments SET status = 'Rejected' WHERE enroll_id = $enroll_id");
          $message = "Enrollment request rejected!";
          $messageType = "error";
      } elseif ($action === 'delete_enrollment') {
          mysqli_query($conn, "DELETE FROM Enrollments WHERE enroll_id = $enroll_id");
          $message = "Enrollment record deleted!";
          $messageType = "success";
      }
  }

  // কাউন্ট স্ট্যাটাস
  $total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Students"))['total'];
  $total_courses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Courses"))['total'];
  $pending_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Enrollments WHERE status =
  'Pending'"))['total'];
  $confirmed_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM Enrollments WHERE status =
  'Confirmed'"))['total'];
  ?>

  <!DOCTYPE html>
  <html lang="en">
  <head>
      <meta charset="UTF-8">
      <title>Admin Portal - Course & Enrollment Management</title>
      <link rel="stylesheet" href="style.css">
  </head>
  <body>

      <!-- Top Navigation -->
      <nav class="navbar">
          <div class="logo">🛠️ Campus Administration</div>
          <div class="nav-links">
              <a href="index.php">Student Portal</a>
              <a href="admin.php" class="active">Admin Panel</a>
          </div>
      </nav>

      <div class="container">

          <?php if (!empty($message)): ?>
              <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
          <?php endif; ?>

          <!-- Summary Stats Boxes -->
          <div class="stats-grid">
              <div class="stat-box">
                  <h3><?php echo $total_students; ?></h3>
                  <p>Total Students</p>
              </div>
              <div class="stat-box">
                  <h3><?php echo $total_courses; ?></h3>
                  <p>Available Courses</p>
              </div>
              <div class="stat-box" style="border-top-color: #f59e0b;">
                  <h3><?php echo $pending_count; ?></h3>
                  <p>Pending Approvals</p>
              </div>
              <div class="stat-box" style="border-top-color: #10b981;">
                  <h3><?php echo $confirmed_count; ?></h3>
                  <p>Confirmed Enrollments</p>
              </div>
          </div>

          <!-- Section 1: Pending Enrollments Approval (3-Table JOIN) -->
          <div class="card">
              <h2 class="card-title">⏳ Pending Enrollment Requests (Require Action)</h2>
              <div class="table-responsive">
                  <table>
                      <thead>
                          <tr>
                              <th>Student ID</th>
                              <th>Student Name</th>
                              <th>Course</th>
                              <th>Applied Time</th>
                              <th>Status</th>
                              <th>Action</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php
                          $pending_sql = "SELECT
                                              e.enroll_id,
                                              s.student_code,
                                              s.name AS student_name,
                                              c.course_code,
                                              c.course_name,
                                              e.applied_at,
                                              e.status
                                          FROM Enrollments e
                                          JOIN Students s ON e.student_id = s.student_id
                                          JOIN Courses c ON e.course_id = c.course_id
                                          WHERE e.status = 'Pending'
                                          ORDER BY e.enroll_id ASC";
                          $p_res = mysqli_query($conn, $pending_sql);

                          if (mysqli_num_rows($p_res) > 0) {
                              while ($p = mysqli_fetch_assoc($p_res)) {
                                  echo "<tr>
                                      <td><strong>{$p['student_code']}</strong></td>
                                      <td>{$p['student_name']}</td>
                                      <td>{$p['course_code']} - {$p['course_name']}</td>
                                      <td>{$p['applied_at']}</td>
                                      <td><span class='badge badge-pending'>Pending</span></td>
                                      <td>
                                          <a href='admin.php?action=confirm&enroll_id={$p['enroll_id']}' class='btn
  btn-success btn-sm'>Confirm</a>
                                          <a href='admin.php?action=reject&enroll_id={$p['enroll_id']}' class='btn
  btn-danger btn-sm'>Reject</a>
                                      </td>
                                  </tr>";
                              }
                          } else {
                              echo "<tr><td colspan='6' style='text-align:center;'>No pending requests! Everything is up
  to date.</td></tr>";
                          }
                          ?>
                      </tbody>
                  </table>
              </div>
          </div>

          <!-- Section 2: Course Management (Add & Remove Courses) -->
          <div class="card">
              <h2 class="card-title">📚 Course Management</h2>

              <!-- Add Course Form -->
              <form method="POST" action="admin.php" style="margin-bottom: 25px;">
                  <div class="form-grid">
                      <div class="form-group">
                          <label>Course Code:</label>
                          <input type="text" name="course_code" placeholder="e.g. CSE401" required>
                      </div>
                      <div class="form-group">
                          <label>Course Name:</label>
                          <input type="text" name="course_name" placeholder="e.g. Artificial Intelligence" required>
                      </div>
                      <div class="form-group">
                          <label>Credits:</label>
                          <input type="number" name="credits" min="1" max="6" value="3" required>
                      </div>
                  </div>
                  <button type="submit" name="add_course" class="btn btn-primary">+ Add New Course</button>
              </form>

              <!-- Existing Course List Table -->
              <h3 style="font-size: 1.05rem; margin-bottom: 10px; color: #475569;">Available Course List</h3>
              <div class="table-responsive">
                  <table>
                      <thead>
                          <tr>
                              <th>ID</th>
                              <th>Course Code</th>
                              <th>Course Name</th>
                              <th>Credits</th>
                              <th>Action</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php
                          $courses = mysqli_query($conn, "SELECT * FROM Courses ORDER BY course_id DESC");
                          while ($c = mysqli_fetch_assoc($courses)) {
                              echo "<tr>
                                  <td>{$c['course_id']}</td>
                                  <td><strong>{$c['course_code']}</strong></td>
                                  <td>{$c['course_name']}</td>
                                  <td>{$c['credits']}</td>
                                  <td>
                                      <a href='admin.php?delete_course={$c['course_id']}' class='btn btn-danger btn-sm'
  onclick='return confirm(\"Are you sure? Removing this course will also delete related enrollments!\");'>Remove</a>
                                  </td>
                              </tr>";
                          }
                          ?>
                      </tbody>
                  </table>
              </div>
          </div>

          <!-- Section 3: All Enrollments Overview -->
          <div class="card">
              <h2 class="card-title">📋 All Enrollment History </h2>
              <div class="table-responsive">
                  <table>
                      <thead>
                          <tr>
                              <th>Student ID</th>
                              <th>Student Name</th>
                              <th>Course</th>
                              <th>Status</th>
                              <th>Action</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php
                          $all_sql = "SELECT
                                          e.enroll_id,
                                          s.student_code,
                                          s.name AS student_name,
                                          c.course_name,
                                          e.status
                                      FROM Enrollments e
                                      JOIN Students s ON e.student_id = s.student_id
                                      JOIN Courses c ON e.course_id = c.course_id
                                      ORDER BY e.enroll_id DESC";
                          $all_res = mysqli_query($conn, $all_sql);
                          while ($row = mysqli_fetch_assoc($all_res)) {
                              $badge_class = strtolower($row['status']);
                              echo "<tr>
                                  <td>{$row['student_code']}</td>
                                  <td>{$row['student_name']}</td>
                                  <td>{$row['course_name']}</td>
                                  <td><span class='badge badge-{$badge_class}'>{$row['status']}</span></td>
                                  <td>
                                      <a href='admin.php?action=delete_enrollment&enroll_id={$row['enroll_id']}'
  class='btn btn-danger btn-sm' onclick='return confirm(\"Delete enrollment?\");'>Delete</a>
                                  </td>
                              </tr>";
                          }
                          ?>
                      </tbody>
                  </table>
              </div>
          </div>

      </div>
                              </tr>";
                          }
                          ?>
                      </tbody>
                  </table>
              </div>
          </div>

      </div>

  </body>
  </html>

                                  <td>
                                      <a href='admin.php?action=delete_enrollment&enroll_id={$row['enroll_id']}'
  class='btn btn-danger btn-sm' onclick='return confirm(\"Delete enrollment?\");'>Delete</a>
                                  </td>
                              </tr>";
                          }
                          ?>
                      </tbody>
                  </table>
              </div>
          </div>

      </div>

  </body>
  </html>

  ---

          </div>

      </div>

  </body>
  </html>