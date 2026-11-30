-- FILE: database/seed/01_vai_tro.sql
-- Tạo sẵn hai vai trò để tài khoản mẫu và tài khoản người dùng có quyền hợp lệ.
INSERT INTO vai_tro (id, ma_vai_tro, ten_vai_tro) VALUES
    (1, 'ADMIN', 'Quản trị viên'),
    (2, 'STAFF', 'Nhân viên');
