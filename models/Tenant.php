<?php
class Tenant {
    private $conn;
    private $table = "tenants";
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // ดึงรายการผู้เช่าทั้งหมด
    public function getAll($active_only = true) {
        $query = "SELECT t.*, r.room_number, r.room_type, r.monthly_rent
                  FROM " . $this->table . " t
                  LEFT JOIN rooms r ON t.room_id = r.room_id";
        
        if ($active_only) {
            $query .= " WHERE t.is_active = 1";
        }
        
        $query .= " ORDER BY r.room_number ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    // ดึงข้อมูลผู้เช่าตาม ID
    public function getById($tenant_id) {
        $query = "SELECT t.*, r.room_number 
                  FROM " . $this->table . " t
                  LEFT JOIN rooms r ON t.room_id = r.room_id
                  WHERE t.tenant_id = :tenant_id 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':tenant_id', $tenant_id);
        $stmt->execute();
        return $stmt->fetch();
    }
    
    // ดึงข้อมูลผู้เช่าตาม User ID
    public function getByUserId($user_id) {
        $query = "SELECT t.*, r.room_number 
                  FROM " . $this->table . " t
                  LEFT JOIN rooms r ON t.room_id = r.room_id
                  WHERE t.user_id = :user_id AND t.is_active = 1 
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetch();
    }
    
    // สร้างผู้เช่าใหม่
    public function create($data) {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, room_id, full_name, phone, id_card, line_id, facebook, 
                   emergency_contact, emergency_phone, move_in_date, deposit_amount, discount_amount) 
                  VALUES (:user_id, :room_id, :full_name, :phone, :id_card, :line_id, :facebook,
                          :emergency_contact, :emergency_phone, :move_in_date, :deposit_amount, :discount_amount)";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':room_id', $data['room_id']);
        $stmt->bindParam(':full_name', $data['full_name']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':id_card', $data['id_card']);
        $stmt->bindParam(':line_id', $data['line_id']);
        $stmt->bindParam(':facebook', $data['facebook']);
        $stmt->bindParam(':emergency_contact', $data['emergency_contact']);
        $stmt->bindParam(':emergency_phone', $data['emergency_phone']);
        $stmt->bindParam(':move_in_date', $data['move_in_date']);
        $stmt->bindParam(':deposit_amount', $data['deposit_amount']);
        $stmt->bindParam(':discount_amount', $data['discount_amount']);
        
        if ($stmt->execute()) {
            // อัพเดทสถานะห้องเป็น occupied
            $updateRoom = "UPDATE rooms SET room_status = 'occupied' WHERE room_id = :room_id";
            $stmtRoom = $this->conn->prepare($updateRoom);
            $stmtRoom->bindParam(':room_id', $data['room_id']);
            $stmtRoom->execute();
            
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    // อัพเดทข้อมูลผู้เช่า
    public function update($tenant_id, $data) {
        $query = "UPDATE " . $this->table . " 
                  SET full_name = :full_name,
                      phone = :phone,
                      line_id = :line_id,
                      facebook = :facebook,
                      emergency_contact = :emergency_contact,
                      emergency_phone = :emergency_phone,
                      discount_amount = :discount_amount
                  WHERE tenant_id = :tenant_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':full_name', $data['full_name']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':line_id', $data['line_id']);
        $stmt->bindParam(':facebook', $data['facebook']);
        $stmt->bindParam(':emergency_contact', $data['emergency_contact']);
        $stmt->bindParam(':emergency_phone', $data['emergency_phone']);
        $stmt->bindParam(':discount_amount', $data['discount_amount']);
        $stmt->bindParam(':tenant_id', $tenant_id);
        
        return $stmt->execute();
    }
    
    // ย้ายผู้เช่าออก (ไม่ลบข้อมูล)
    public function moveOut($tenant_id, $move_out_date) {
        $query = "UPDATE " . $this->table . " 
                  SET is_active = 0, 
                      move_out_date = :move_out_date 
                  WHERE tenant_id = :tenant_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':move_out_date', $move_out_date);
        $stmt->bindParam(':tenant_id', $tenant_id);
        
        return $stmt->execute();
    }
}
?>