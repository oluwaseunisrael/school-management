<?php

/**
 * Check if student has released results for a specific term
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student ID
 * @param int $term_id Term ID
 * @return bool True if student has released results for the term
 */
function hasStudentTermResults($conn, $student_id, $term_id) {
    $release_check = "SELECT COUNT(*) as result_count FROM exam_results 
                     WHERE student_id = ? AND term_id = ? AND is_released = 1";
    $stmt = $conn->prepare($release_check);
    $stmt->bind_param("ii", $student_id, $term_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $release_status = $result->fetch_assoc();
    $stmt->close();
    
    return $release_status && $release_status['result_count'] > 0;
}

/**
 * Get term sequence and display name
 * 
 * @param int $term_id Term ID
 * @param mysqli $conn Database connection
 * @return array Array with sequence and display name
 */
function getTermSequenceAndName($term_id, $conn) {
    $query = "SELECT term_name FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $term = mysqli_fetch_assoc($result);
        $term_name = trim($term['term_name']);
        $term_name_lower = strtolower($term_name);
        
        // Determine sequence and proper display name
        if (strpos($term_name_lower, 'first') !== false || strpos($term_name_lower, '1') !== false || strpos($term_name_lower, 'one') !== false) {
            $sequence = 1;
            $display_name = 'First Term';
        } elseif (strpos($term_name_lower, 'second') !== false || strpos($term_name_lower, '2') !== false || strpos($term_name_lower, 'two') !== false) {
            $sequence = 2;
            $display_name = 'Second Term';
        } elseif (strpos($term_name_lower, 'third') !== false || strpos($term_name_lower, '3') !== false || strpos($term_name_lower, 'three') !== false) {
            $sequence = 3;
            $display_name = 'Third Term';
        } else {
            $sequence = 0;
            $display_name = $term_name; // Use original name if not matched
        }
        
        return [
            'sequence' => $sequence,
            'display_name' => $display_name,
            'original_name' => $term_name
        ];
    }
    return ['sequence' => 0, 'display_name' => 'Unknown Term', 'original_name' => ''];
}

/**
 * Get academic year for a term
 * 
 * @param int $term_id Term ID
 * @param mysqli $conn Database connection
 * @return string Academic year
 */
function getAcademicYear($term_id, $conn) {
    $query = "SELECT academic_year FROM terms WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $term_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $term = mysqli_fetch_assoc($result);
        return $term['academic_year'];
    }
    return '';
}

/**
 * Get all term scores for a subject across terms in an academic year
 * 
 * @param int $student_id Student ID
 * @param int $subject_id Subject ID
 * @param int $class_id Class ID
 * @param int $section_id Section ID
 * @param string $academic_year Academic year
 * @param mysqli $conn Database connection
 * @return array Term scores data
 */
function getAllTermScores($student_id, $subject_id, $class_id, $section_id, $academic_year, $conn) {
    $term_scores = [
        'first_term_score' => 0,
        'second_term_score' => 0,
        'third_term_score' => 0,
        'first_term_exists' => false,
        'second_term_exists' => false,
        'third_term_exists' => false
    ];
    
    if (empty($academic_year)) {
        return $term_scores;
    }
    
    $query = "SELECT t.id, t.term_name FROM terms t WHERE t.academic_year = ? ORDER BY t.start_date";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $academic_year);
    mysqli_stmt_execute($stmt);
    $terms_result = mysqli_stmt_get_result($stmt);
    
    $terms = [];
    while ($term = mysqli_fetch_assoc($terms_result)) {
        $terms[] = $term;
    }
    
    foreach ($terms as $term) {
        $term_name_lower = strtolower(trim($term['term_name']));
        $term_id = $term['id'];
        
        $score_query = "SELECT total_score FROM exam_results 
                       WHERE student_id = ? AND subject_id = ? 
                       AND class_id = ? AND section_id = ? AND term_id = ?";
        $stmt = mysqli_prepare($conn, $score_query);
        mysqli_stmt_bind_param($stmt, 'iiiii', $student_id, $subject_id, $class_id, $section_id, $term_id);
        mysqli_stmt_execute($stmt);
        $score_result = mysqli_stmt_get_result($stmt);
        
        if ($score_result && mysqli_num_rows($score_result) > 0) {
            $row = mysqli_fetch_assoc($score_result);
            $score = floatval($row['total_score']);
            
            if (strpos($term_name_lower, 'first') !== false || strpos($term_name_lower, '1') !== false || strpos($term_name_lower, 'one') !== false) {
                $term_scores['first_term_score'] = $score;
                $term_scores['first_term_exists'] = true;
            } elseif (strpos($term_name_lower, 'second') !== false || strpos($term_name_lower, '2') !== false || strpos($term_name_lower, 'two') !== false) {
                $term_scores['second_term_score'] = $score;
                $term_scores['second_term_exists'] = true;
            } elseif (strpos($term_name_lower, 'third') !== false || strpos($term_name_lower, '3') !== false || strpos($term_name_lower, 'three') !== false) {
                $term_scores['third_term_score'] = $score;
                $term_scores['third_term_exists'] = true;
            }
        }
    }
    
    return $term_scores;
}

/**
 * Calculate cumulative score based on term sequence
 * 
 * @param float $current_score Current term score
 * @param array $term_scores All term scores data
 * @param int $current_term_seq Current term sequence (1, 2, or 3)
 * @return array Cumulative score data
 */
function calculateCumulativeScore($current_score, $term_scores, $current_term_seq) {
    $first_term_score = $term_scores['first_term_score'];
    $second_term_score = $term_scores['second_term_score'];
    $third_term_score = $term_scores['third_term_score'];
    $first_term_exists = $term_scores['first_term_exists'];
    $second_term_exists = $term_scores['second_term_exists'];
    $third_term_exists = $term_scores['third_term_exists'];
    
    // Update current term score
    if ($current_term_seq == 1) {
        $first_term_score = $current_score;
        $first_term_exists = true;
    } elseif ($current_term_seq == 2) {
        $second_term_score = $current_score;
        $second_term_exists = true;
    } elseif ($current_term_seq == 3) {
        $third_term_score = $current_score;
        $third_term_exists = true;
    }
    
    $cumulative_score = 0;
    $term_count = 0;
    $total_score = 0;
    
    if ($first_term_exists) {
        $total_score += $first_term_score;
        $term_count++;
    }
    
    if ($second_term_exists) {
        $total_score += $second_term_score;
        $term_count++;
    }
    
    if ($third_term_exists) {
        $total_score += $third_term_score;
        $term_count++;
    }
    
    // Calculate cumulative based on term sequence
    if ($term_count > 0) {
        if ($current_term_seq == 1) {
            // First Term: show only first term score
            $cumulative_score = $current_score;
        } elseif ($current_term_seq == 2 || $current_term_seq == 3) {
            $cumulative_score = $term_count > 1 ? ($total_score / $term_count) : $current_score;
        }
    } else {
        $cumulative_score = $current_score;
    }
    
    return [
        'cumulative_score' => round($cumulative_score, 2),
        'first_term_score' => $first_term_score,
        'second_term_score' => $second_term_score,
        'third_term_score' => $third_term_score,
        'first_term_exists' => $first_term_exists,
        'second_term_exists' => $second_term_exists,
        'third_term_exists' => $third_term_exists
    ];
}

/**
 * Get grade based on percentage score
 * 
 * @param float $percentage Percentage score
 * @return string Grade (A+, A, B+, B, C, D, F)
 */
function getGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    elseif ($percentage >= 80) return 'A';
    elseif ($percentage >= 70) return 'B+';
    elseif ($percentage >= 60) return 'B';
    elseif ($percentage >= 50) return 'C';
    elseif ($percentage >= 40) return 'D';
    else return 'F';
}

/**
 * Get grade remarks based on grade
 * 
 * @param string $grade Grade
 * @return string Remarks
 */
function getGradeRemarks($grade) {
    $remarks = [
        'A+' => 'Excellent',
        'A' => 'Very Good',
        'B+' => 'Good',
        'B' => 'Satisfactory',
        'C' => 'Average',
        'D' => 'Below Average',
        'F' => 'Fail'
    ];
    
    return isset($remarks[$grade]) ? $remarks[$grade] : 'Unknown';
}

/**
 * Get student's results for a specific term
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student ID
 * @param int $term_id Term ID
 * @return array Student results data
 */
function getStudentTermResults($conn, $student_id, $term_id) {
    $results = [];
    
    // Fetch all results for this student and term
    $query = "SELECT er.*, s.subject_name
              FROM exam_results er 
              JOIN subjects s ON er.subject_id = s.id 
              WHERE er.student_id = ? AND er.term_id = ? 
              AND er.is_released = 1
              ORDER BY s.subject_name";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $student_id, $term_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $results[] = [
            'subject_id' => $row['subject_id'],
            'subject_name' => $row['subject_name'],
            'ca_score' => $row['ca_score'],
            'exam_score' => $row['exam_score'],
            'total_score' => $row['total_score'],
            'class_id' => $row['class_id'],
            'section_id' => $row['section_id']
        ];
    }
    
    $stmt->close();
    return $results;
}

/**
 * Get student's attendance for a specific term
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student ID
 * @param int $term_id Term ID
 * @return array Attendance data
 */
function getStudentAttendance($conn, $student_id, $term_id) {
    $query = "SELECT 
             COUNT(*) as total_days,
             SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
             SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
             SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
             SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_days
             FROM attendance 
             WHERE student_id = ? AND term_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $student_id, $term_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $attendance = $result->fetch_assoc();
    $stmt->close();
    
    if (!$attendance) {
        return [
            'total_days' => 0,
            'present_days' => 0,
            'absent_days' => 0,
            'late_days' => 0,
            'half_days' => 0,
            'attendance_percentage' => 0
        ];
    }
    
    // Calculate attendance percentage
    $total_days = $attendance['total_days'];
    $effective_present = $attendance['present_days'] + 
                        ($attendance['late_days'] * 0.5) + 
                        ($attendance['half_days'] * 0.5);
    
    $attendance['attendance_percentage'] = $total_days > 0 ? 
        round(($effective_present / $total_days) * 100, 2) : 0;
    
    return $attendance;
}

/**
 * Generate PDF report for student results
 * 
 * @param array $student Student data
 * @param array $term Term data
 * @param array $results Results data
 * @param array $attendance Attendance data
 * @param array $school_info School information
 * @param TCPDF $pdf TCPDF object
 */
function generatePDFReport($student, $term, $results, $attendance, $school_info, $pdf) {
    // Get term info
    $term_info = getTermSequenceAndName($term['id'], $GLOBALS['conn']);
    $term_display_name = $term_info['display_name'];
    
    // Calculate overall statistics
    $overall_total_marks = 0;
    $overall_obtained_marks = 0;
    
    foreach ($results as $result) {
        $overall_obtained_marks += $result['total_score'];
        $overall_total_marks += 100;
    }
    
    $overall_percentage = $overall_total_marks > 0 ? 
        ($overall_obtained_marks / $overall_total_marks) * 100 : 0;
    $overall_grade = getGrade($overall_percentage);
    
    // School header with logo
    $html = '
    <div style="text-align: center;">
        <table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tr>
                <td width="20%" style="text-align: left; vertical-align: middle;">';
    
    $logo_path = '';
    if (!empty($school_info['logo'])) {
        if (file_exists('../uploads/' . $school_info['logo'])) {
            $logo_path = '../uploads/' . $school_info['logo'];
        } elseif (file_exists('uploads/' . $school_info['logo'])) {
            $logo_path = 'uploads/' . $school_info['logo'];
        }
    }
    
    if (!empty($logo_path) && file_exists($logo_path)) {
        $imageData = base64_encode(file_get_contents($logo_path));
        $imageInfo = getimagesize($logo_path);
        $mimeType = $imageInfo['mime'];
        $html .= '<img src="data:' . $mimeType . ';base64,' . $imageData . '" style="height: 80px; width:80px; object-fit:contain;">';
    }
    
    $html .= '</td>
                <td width="60%" style="text-align: center; vertical-align: middle;">
                    <h1 style="font-size: 18px; margin-bottom: 5px;">' . $school_info['school_name'] . '</h1>
                    <p style="font-size: 12px; margin: 0;">' . $school_info['address'] . '</p>
                    <p style="font-size: 12px; margin: 0;">Phone: ' . $school_info['phone'] . ' | Email: ' . $school_info['email'] . '</p>
                    <p style="font-size: 12px; margin: 0; font-style: italic;">' . $school_info['motto'] . '</p>
                </td>
                <td width="20%" style="text-align: right; vertical-align: middle;"></td>
            </tr>
        </table>
        <hr style="margin: 10px 0;">
    </div>
    
    <h2 style="text-align: center; font-size: 16px; margin: 10px 0;">TERM REPORT CARD - ' . $term_display_name . '</h2>
    
    <table border="0" cellpadding="5" width="100%">
        <tr>
            <td width="50%">
                <strong>Student Name:</strong> ' . $student['full_name'] . '<br>
                <strong>Student ID:</strong> ' . $student['student_id'] . '<br>
                <strong>Roll Number:</strong> ' . $student['roll_number'] . '
            </td>
            <td width="50%">
                <strong>Class:</strong> ' . $student['class_name'] . ' - ' . $student['section_name'] . '<br>
                <strong>Academic Year:</strong> ' . $term['academic_year'] . '<br>
                <strong>Term:</strong> ' . $term['term_name'] . '
            </td>
        </tr>
    </table>
    
    <br>
    
    <h3 style="font-size: 14px; margin: 10px 0;">ACADEMIC PERFORMANCE</h3>
    <table border="1" cellpadding="5" width="100%" style="font-size: 9px;">
        <tr style="background-color: #f2f2f2;">
            <th width="30%"><strong>Subject</strong></th>
            <th width="15%"><strong>CA (40%)</strong></th>
            <th width="15%"><strong>Exam (60%)</strong></th>
            <th width="15%"><strong>Total (100%)</strong></th>
            <th width="10%"><strong>Grade</strong></th>
            <th width="15%"><strong>Remarks</strong></th>
        </tr>';
    
    foreach ($results as $result) {
        $grade = getGrade($result['total_score']);
        $remarks = getGradeRemarks($grade);
        
        $html .= '
        <tr>
            <td>' . $result['subject_name'] . '</td>
            <td>' . number_format($result['ca_score'], 1) . '</td>
            <td>' . number_format($result['exam_score'], 1) . '</td>
            <td>' . number_format($result['total_score'], 1) . '</td>
            <td>' . $grade . '</td>
            <td>' . $remarks . '</td>
        </tr>';
    }
    
    // Add summary row
    $html .= '
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <td colspan="3" align="right"><strong>Overall Average:</strong></td>
            <td>' . number_format($overall_percentage, 1) . '%</td>
            <td>' . $overall_grade . '</td>
            <td>' . getGradeRemarks($overall_grade) . '</td>
        </tr>
    </table>
    
    <br>
    
    <h3 style="font-size: 14px; margin: 10px 0;">ATTENDANCE RECORD</h3>
    <table border="1" cellpadding="5" width="100%">
        <tr style="background-color: #f2f2f2;">
            <th width="20%"><strong>Total Days</strong></th>
            <th width="20%"><strong>Present</strong></th>
            <th width="20%"><strong>Absent</strong></th>
            <th width="20%"><strong>Late</strong></th>
            <th width="20%"><strong>Attendance %</strong></th>
        </tr>
        <tr>
            <td>' . $attendance['total_days'] . '</td>
            <td>' . $attendance['present_days'] . '</td>
            <td>' . $attendance['absent_days'] . '</td>
            <td>' . $attendance['late_days'] . '</td>
            <td>' . number_format($attendance['attendance_percentage'], 2) . '%</td>
        </tr>
    </table>
    
    <br>
    
    <h3 style="font-size: 14px; margin: 10px 0;">GRADING SYSTEM</h3>
    <table border="1" cellpadding="5" width="100%" style="font-size: 8px;">
        <tr style="background-color: #f2f2f2;">
            <th width="15%"><strong>Percentage</strong></th>
            <th width="10%"><strong>Grade</strong></th>
            <th width="25%"><strong>Remarks</strong></th>
            <th width="15%"><strong>Percentage</strong></th>
            <th width="10%"><strong>Grade</strong></th>
            <th width="25%"><strong>Remarks</strong></th>
        </tr>
        <tr>
            <td>90-100%</td>
            <td>A+</td>
            <td>Excellent</td>
            <td>50-59%</td>
            <td>C</td>
            <td>Average</td>
        </tr>
        <tr>
            <td>80-89%</td>
            <td>A</td>
            <td>Very Good</td>
            <td>40-49%</td>
            <td>D</td>
            <td>Below Average</td>
        </tr>
        <tr>
            <td>70-79%</td>
            <td>B+</td>
            <td>Good</td>
            <td>Below 40%</td>
            <td>F</td>
            <td>Fail</td>
        </tr>
        <tr>
            <td>60-69%</td>
            <td>B</td>
            <td>Satisfactory</td>
            <td colspan="3"></td>
        </tr>
    </table>
    
    <br>
    
    <table border="0" cellpadding="5" width="100%">
        <tr>
            <td width="50%">
                <strong>Class Teacher\'s Remarks:</strong><br>
                <br><br><br>
                _________________________<br>
                Signature & Date
            </td>
            <td width="50%">
                <strong>Principal\'s Remarks:</strong><br>
                <br><br><br>
                _________________________<br>
                Signature & Date
            </td>
        </tr>
    </table>
    
    <div style="text-align: center; margin-top: 20px; font-size: 8px; color: #666;">
        <strong>Report Generated:</strong> ' . date('F j, Y g:i A') . ' | 
        <strong>Term:</strong> ' . $term_display_name . ' | 
        This is a computer generated report.
    </div>';
    
    // Output HTML content to PDF
    $pdf->writeHTML($html, true, false, true, false, '');
}

/**
 * Get available academic years for a student
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student ID
 * @return array List of academic years
 */
function getStudentAcademicYears($conn, $student_id) {
    $years = [];
    
    // Get academic years where student has results
    $query = "SELECT DISTINCT t.academic_year 
              FROM terms t
              JOIN exam_results er ON t.id = er.term_id
              WHERE er.student_id = ? AND er.is_released = 1
              ORDER BY t.academic_year DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $years[] = $row['academic_year'];
    }
    
    $stmt->close();
    
    // If no years with results, get all academic years from terms table
    if (empty($years)) {
        $query = "SELECT DISTINCT academic_year FROM terms ORDER BY academic_year DESC";
        $result = $conn->query($query);
        
        while ($row = $result->fetch_assoc()) {
            $years[] = $row['academic_year'];
        }
    }
    
    return $years;
}

/**
 * Get available terms for a student in an academic year
 * 
 * @param mysqli $conn Database connection
 * @param int $student_id Student ID
 * @param string $academic_year Academic year
 * @return array List of terms
 */
function getStudentTerms($conn, $student_id, $academic_year) {
    $terms = [];
    
    // Get terms for the academic year where student has results
    $query = "SELECT DISTINCT t.id, t.term_name, t.academic_year
              FROM terms t
              JOIN exam_results er ON t.id = er.term_id
              WHERE er.student_id = ? 
              AND er.is_released = 1
              AND t.academic_year = ?
              ORDER BY 
                  CASE 
                      WHEN LOWER(t.term_name) LIKE '%first%' OR LOWER(t.term_name) LIKE '%1%' OR LOWER(t.term_name) LIKE '%one%' THEN 1
                      WHEN LOWER(t.term_name) LIKE '%second%' OR LOWER(t.term_name) LIKE '%2%' OR LOWER(t.term_name) LIKE '%two%' THEN 2
                      WHEN LOWER(t.term_name) LIKE '%third%' OR LOWER(t.term_name) LIKE '%3%' OR LOWER(t.term_name) LIKE '%three%' THEN 3
                      ELSE 4
                  END";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $student_id, $academic_year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $terms[] = $row;
    }
    
    $stmt->close();
    
    // If no terms with results, get all terms for the academic year
    if (empty($terms)) {
        $query = "SELECT id, term_name, academic_year 
                  FROM terms 
                  WHERE academic_year = ?
                  ORDER BY 
                      CASE 
                          WHEN LOWER(term_name) LIKE '%first%' OR LOWER(term_name) LIKE '%1%' OR LOWER(term_name) LIKE '%one%' THEN 1
                          WHEN LOWER(term_name) LIKE '%second%' OR LOWER(term_name) LIKE '%2%' OR LOWER(term_name) LIKE '%two%' THEN 2
                          WHEN LOWER(term_name) LIKE '%third%' OR LOWER(term_name) LIKE '%3%' OR LOWER(term_name) LIKE '%three%' THEN 3
                          ELSE 4
                      END";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $academic_year);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $terms[] = $row;
        }
        
        $stmt->close();
    }
    
    return $terms;
}
?>