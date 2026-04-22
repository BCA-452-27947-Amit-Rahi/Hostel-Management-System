<?php
$page_title = "Room Management";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Handle room operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_room'])) {
        $room_number = $_POST['room_number'];
        $type = $_POST['type'];
        $capacity = $_POST['capacity'];
        $rent = $_POST['rent'];
        
        $stmt = $conn->prepare("INSERT INTO rooms (room_number, type, capacity, rent) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssid", $room_number, $type, $capacity, $rent);
        
        if ($stmt->execute()) {
            $message = "Room added successfully";
        } else {
            $error = "Failed to add room. Room number might already exist.";
        }
    }
    
    if (isset($_POST['allocate_room'])) {
        $room_id = $_POST['room_id'];
        $student_id = $_POST['student_id'];
        
        // Get room details and current occupancy
        $room_check = $conn->prepare("SELECT r.status, r.capacity, r.type, COUNT(ra.id) as current_occupancy 
                                   FROM rooms r 
                                   LEFT JOIN room_allocations ra ON r.id = ra.room_id AND ra.status = 'active' 
                                   WHERE r.id = ? 
                                   GROUP BY r.id");
        $room_check->bind_param("i", $room_id);
        $room_check->execute();
        $room_data = $room_check->get_result()->fetch_assoc();
        
        if ($room_data) {
            $room_status = $room_data['status'];
            $room_capacity = $room_data['capacity'];
            $current_occupancy = $room_data['current_occupancy'];
            $room_type = $room_data['type'];
            
            // Check if room has space available
            if ($current_occupancy < $room_capacity) {
                // Check if student already has a room
                $student_check = $conn->prepare("SELECT COUNT(*) as count FROM room_allocations WHERE student_id = ? AND status = 'active'");
                $student_check->bind_param("i", $student_id);
                $student_check->execute();
                $has_room = $student_check->get_result()->fetch_assoc()['count'];
                
                if ($has_room == 0) {
                    $stmt = $conn->prepare("INSERT INTO room_allocations (student_id, room_id) VALUES (?, ?)");
                    $stmt->bind_param("ii", $student_id, $room_id);
                    
                    if ($stmt->execute()) {
                        // Update room status only if it's now fully occupied
                        if ($current_occupancy + 1 >= $room_capacity) {
                            $update_room = $conn->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
                            $update_room->bind_param("i", $room_id);
                            $update_room->execute();
                        }
                        
                        $message = "Room allocated successfully. Room now has " . ($current_occupancy + 1) . "/" . $room_capacity . " students.";
                    } else {
                        $error = "Failed to allocate room";
                    }
                } else {
                    $error = "Student already has a room allocated";
                }
            } else {
                $error = "Room is at full capacity (" . $room_capacity . " students)";
            }
        } else {
            $error = "Room not found";
        }
    }
    
    if (isset($_POST['deallocate_room'])) {
        $allocation_id = $_POST['allocation_id'];
        $room_id = $_POST['room_id'];
        
        // Get room details before deallocation
        $room_check = $conn->prepare("SELECT r.capacity, COUNT(ra.id) as current_occupancy 
                                   FROM rooms r 
                                   LEFT JOIN room_allocations ra ON r.id = ra.room_id AND ra.status = 'active' 
                                   WHERE r.id = ? 
                                   GROUP BY r.id");
        $room_check->bind_param("i", $room_id);
        $room_check->execute();
        $room_data = $room_check->get_result()->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE room_allocations SET status = 'deallocated', deallocated_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $allocation_id);
        
        if ($stmt->execute()) {
            // Update room status to available if there's now space
            if ($room_data && $room_data['current_occupancy'] <= $room_data['capacity']) {
                $update_room = $conn->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                $update_room->bind_param("i", $room_id);
                $update_room->execute();
            }
            
            $message = "Room deallocated successfully";
        } else {
            $error = "Failed to deallocate room";
        }
    }
}

// Get rooms with allocations and occupancy data
$rooms_query = "
    SELECT r.*, 
           ra.id as allocation_id,
           ra.student_id,
           s.name as student_name,
           s.email as student_email,
           s.phone as student_phone,
           COALESCE(occupancy.current_occupancy, 0) as current_occupancy,
           CASE 
               WHEN COALESCE(occupancy.current_occupancy, 0) = 0 THEN 'available'
               WHEN COALESCE(occupancy.current_occupancy, 0) >= r.capacity THEN 'occupied'
               WHEN r.type = 'single' AND COALESCE(occupancy.current_occupancy, 0) = 1 THEN 'occupied'
               ELSE 'partially_occupied'
           END as occupancy_status
    FROM rooms r
    LEFT JOIN room_allocations ra ON r.id = ra.room_id AND ra.status = 'active'
    LEFT JOIN students s ON ra.student_id = s.id
    LEFT JOIN (
        SELECT room_id, COUNT(*) as current_occupancy
        FROM room_allocations 
        WHERE status = 'active' 
        GROUP BY room_id
    ) occupancy ON r.id = occupancy.room_id
    ORDER BY r.room_number, ra.id";
$rooms_result = $conn->query($rooms_query);

// Group allocations by room
$rooms = [];
if ($rooms_result) {
    while ($row = $rooms_result->fetch_assoc()) {
        $room_id = $row['id'];
        if (!isset($rooms[$room_id])) {
            $rooms[$room_id] = [
                'id' => $row['id'],
                'room_number' => $row['room_number'],
                'type' => $row['type'],
                'capacity' => $row['capacity'],
                'rent' => $row['rent'],
                'status' => $row['occupancy_status'] ?? 'available',
                'current_occupancy' => $row['current_occupancy'] ?? 0,
                'students' => []
            ];
        }
        if ($row['student_id']) {
            $rooms[$room_id]['students'][] = [
                'id' => $row['student_id'],
                'name' => $row['student_name'],
                'email' => $row['student_email'],
                'phone' => $row['student_phone'],
                'allocation_id' => $row['allocation_id']
            ];
        }
    }
}
$rooms = array_values($rooms);

// Get active students for allocation dropdown (only those without rooms)
$students_query = "
    SELECT s.id, s.name, s.email 
    FROM students s 
    WHERE s.status = 'active' 
    AND s.id NOT IN (
        SELECT DISTINCT ra.student_id 
        FROM room_allocations ra 
        WHERE ra.status = 'active'
    ) 
    ORDER BY s.name";
$students = $conn->query($students_query)->fetch_all(MYSQLI_ASSOC);

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4 p-4 rounded-3 shadow-lg" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); border: 1px solid rgba(255, 255, 255, 0.2);">
        <h2 class="text-white fw-bold mb-0" style="font-size: 1.8rem; text-transform: uppercase; letter-spacing: 1px; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
            <i class="fas fa-bed me-2" style="color: #3B82F6;"></i>
            Room Management
            <i class="fas fa-door-open ms-2" style="color: #3B82F6;"></i>
        </h2>
        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addRoomModal">
            <i class="fas fa-plus"></i> Add Room
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Room Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($rooms); ?></div>
                <div class="stat-label">Total Rooms</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($rooms, fn($r) => $r['status'] == 'available')); ?></div>
                <div class="stat-label">Available</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($rooms, fn($r) => $r['status'] == 'occupied')); ?></div>
                <div class="stat-label">Fully Occupied</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo array_sum(array_column($rooms, 'capacity')); ?></div>
                <div class="stat-label">Total Capacity</div>
            </div>
        </div>
    </div>

    <!-- Rooms Table -->
    <div class="card shadow-lg border-0" style="background: var(--card-bg); border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">
        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); box-shadow: 0 4px 20px rgba(109, 93, 246, 0.6); border-bottom: 2px solid #6D5DF6;">
            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.2rem; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);">
                <i class="fas fa-door-open me-2 animate-pulse" style="color: #22C55E;"></i>
                <span class="bg-white text-primary px-4 py-2 rounded-pill fw-bold">Rooms List</span>
                <i class="fas fa-bed ms-2 animate-pulse" style="color: #22C55E;"></i>
            </h5>
        </div>
        <div class="card-body p-0" style="background: var(--card-bg);">
            <div class="table-responsive" style="max-height: 70vh; overflow-y: auto;">
                <table class="table table-hover table-striped mb-0" style="font-size: 0.9rem; min-width: 1000px; background: var(--card-bg);">
                    <thead class="bg-gradient sticky-top" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; z-index: 10; border-bottom: 2px solid #6D5DF6;">
                        <tr style="height: 60px;">
                            <th class="border-0 text-warning text-center" style="width: 120px;"><i class="fas fa-hashtag me-1"></i>Room Number</th>
                            <th class="border-0 text-success text-center" style="width: 100px;"><i class="fas fa-home me-1"></i>Type</th>
                            <th class="border-0 text-info text-center" style="width: 100px;"><i class="fas fa-users me-1"></i>Capacity</th>
                            <th class="border-0 text-warning text-center" style="width: 120px;"><i class="fas fa-rupee-sign me-1"></i>Rent</th>
                            <th class="border-0 text-success text-center" style="width: 120px;"><i class="fas fa-info-circle me-1"></i>Status</th>
                            <th class="border-0 text-info" style="width: 300px;"><i class="fas fa-user-check me-1"></i>Allocated To</th>
                            <th class="border-0 text-light text-center" style="width: 180px;"><i class="fas fa-cogs me-1"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                        <tr style="height: 80px; vertical-align: middle;" style="border-left: 4px solid <?php echo $room['status'] == 'available' ? '#10B981' : ($room['status'] == 'partially_occupied' ? '#F59E0B' : '#EF4444'); ?>; background: <?php echo $room['status'] == 'available' ? 'linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.1))' : ($room['status'] == 'partially_occupied' ? 'linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(245, 158, 11, 0.1))' : 'linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(239, 68, 68, 0.1))'); ?>;">
                            <td class="text-center align-middle">
                                <div class="fw-bold" style="color: #000000; font-size: 1.1em; font-weight: 600;">
                                    <i class="fas fa-door-closed me-2" style="color: #EF4444;"></i>
                                    <?php echo htmlspecialchars($room['room_number']); ?>
                                </div>
                            </td>
                            <td class="text-center align-middle">
                                <div class="fw-semibold" style="color: #000000; font-size: 1.05em; font-weight: 600;">
                                    <i class="fas fa-<?php echo $room['type'] == 'single' ? 'user' : ($room['type'] == 'double' ? 'users' : 'users'); ?> me-1" style="color: #3B82F6;"></i>
                                    <?php echo ucfirst($room['type']); ?>
                                </div>
                            </td>
                            <td class="text-center align-middle">
                                <div class="fw-semibold" style="color: #000000; font-size: 1.05em; font-weight: 600;">
                                    <i class="fas fa-user-friends me-1" style="color: #10B981;"></i>
                                    <?php echo $room['current_occupancy']; ?>/<?php echo $room['capacity']; ?>
                                </div>
                            </td>
                            <td class="text-center align-middle">
                                <div class="fw-semibold" style="color: #000000; font-size: 1.05em; font-weight: 600;">
                                    <i class="fas fa-money-bill-wave me-1" style="color: #8B5CF6;"></i>
                                    ₹<?php echo number_format($room['rent'], 2); ?>
                                </div>
                            </td>
                            <td class="text-center align-middle">
                                <?php if ($room['status'] == 'available'): ?>
                                    <span class="badge bg-success fs-6 px-3 py-2">
                                        <i class="fas fa-check-circle me-1"></i>Available
                                    </span>
                                <?php elseif ($room['status'] == 'partially_occupied'): ?>
                                    <span class="badge bg-warning fs-6 px-3 py-2">
                                        <i class="fas fa-exclamation-triangle me-1"></i>Partial
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger fs-6 px-3 py-2">
                                        <i class="fas fa-home me-1"></i>Full
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <?php if (!empty($room['students'])): ?>
                                    <?php foreach ($room['students'] as $index => $student): ?>
                                        <div class="p-2 rounded mb-1" style="background: rgba(109, 93, 246, 0.08); border: 1px solid rgba(109, 93, 246, 0.2); box-shadow: 0 1px 4px rgba(109, 93, 246, 0.1);">
                                            <div class="fw-semibold" style="color: #000000; font-size: 0.95em; font-weight: 600; margin-bottom: 3px;">
                                                <i class="fas fa-user-graduate me-1" style="color: #6D5DF6; font-size: 0.9em;"></i>
                                                <?php echo htmlspecialchars($student['name']); ?>
                                            </div>
                                            <div class="d-flex align-items-center mb-1" style="color: #6B7280; font-size: 0.8em;">
                                                <i class="fas fa-envelope me-1" style="color: #6B7280; width: 12px; font-size: 0.8em;"></i>
                                                <?php echo htmlspecialchars($student['email']); ?>
                                            </div>
                                            <div class="d-flex align-items-center" style="color: #6B7280; font-size: 0.8em;">
                                                <i class="fas fa-phone me-1" style="color: #6B7280; width: 12px; font-size: 0.8em;"></i>
                                                <?php echo !empty($student['phone']) ? htmlspecialchars($student['phone']) : 'No phone'; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="fst-italic p-2 rounded" style="background: rgba(107, 114, 128, 0.08); border: 1px solid rgba(107, 114, 128, 0.2); color: #000000; font-size: 0.9em;">
                                        <i class="fas fa-user-slash me-1" style="color: #6B7280; font-size: 0.9em;"></i>
                                        Not allocated
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-middle">
                                <div class="d-flex flex-column gap-1">
                                <?php if ($room['current_occupancy'] < $room['capacity']): ?>
                                    <button class="btn btn-sm btn-primary w-100" data-bs-toggle="modal" data-bs-target="#allocateModal" 
                                            onclick="setAllocateData(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['room_number']); ?>')">
                                        <i class="fas fa-user-plus"></i> Allocate
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (!empty($room['students'])): ?>
                                    <?php foreach ($room['students'] as $student): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="deallocate_room" value="1">
                                            <input type="hidden" name="allocation_id" value="<?php echo $student['allocation_id']; ?>">
                                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger w-100" onclick="return confirm('Deallocate <?php echo htmlspecialchars($student['name']); ?> from room <?php echo htmlspecialchars($room['room_number']); ?>?')">
                                                <i class="fas fa-user-minus"></i> Deallocate
                                            </button>
                                        </form>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($rooms)): ?>
                    <div class="text-center py-5" style="background: var(--card-bg);">
                        <i class="fas fa-door-open fa-3x text-muted mb-3" style="color: #94A3B8;"></i>
                        <p class="text-muted fs-5" style="color: #94A3B8;">No rooms found</p>
                        <p class="text-muted" style="color: #94A3B8;">Add your first room to get started with room management.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Room Modal -->
<div class="modal fade" id="addRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Room Number</label>
                        <input type="text" class="form-control" name="room_number" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select class="form-control" name="type" required>
                            <option value="">Select Type</option>
                            <option value="single">Single</option>
                            <option value="double">Double</option>
                            <option value="dorm">Dormitory</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacity</label>
                        <input type="number" class="form-control" name="capacity" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Monthly Rent (₹)</label>
                        <input type="number" class="form-control" name="rent" min="0" step="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_room" class="btn btn-primary">Add Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Allocate Room Modal -->
<div class="modal fade" id="allocateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Allocate Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="allocateRoomId" name="room_id">
                    <div class="mb-3">
                        <label class="form-label">Room</label>
                        <input type="text" class="form-control" id="allocateRoomNumber" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Student</label>
                        <select class="form-control" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="allocate_room" class="btn btn-primary">Allocate Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
function setAllocateData(roomId, roomNumber) {
    document.getElementById('allocateRoomId').value = roomId;
    document.getElementById('allocateRoomNumber').value = roomNumber;
}
</script>
