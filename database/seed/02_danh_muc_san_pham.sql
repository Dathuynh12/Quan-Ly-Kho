-- FILE: database/seed/02_danh_muc_san_pham.sql
-- Tạo danh mục trước sản phẩm vì mỗi sản phẩm phải tham chiếu một danh mục có thật.
INSERT INTO danh_muc (id, ten_danh_muc) VALUES
    (1, 'Ví'),
    (2, 'Dép'),
    (3, 'Giày'),
    (4, 'Balo');

-- Tạo bảy mã mẫu để kiểm tra tìm kiếm, thuộc tính size/màu và trạng thái còn hàng/hết hàng.
INSERT INTO san_pham (id, ma_san_pham, ten_san_pham, danh_muc_id, size, mau_sac, trang_thai) VALUES
    (1, 'MULE39D', 'Dép Mule đen', 2, '39', 'đen', 1),
    (2, 'MULE39DT', 'Dép Mule đen trắng', 2, NULL, 'đen trắng', 1),
    (3, 'MINIMERCURYX', 'Ví Mini Mercury xanh', 1, NULL, 'xanh', 1),
    (4, 'MERCURYD', 'Ví Mercury đen', 1, NULL, 'đen', 1),
    (5, 'RON40D', 'Giày Ron đen', 3, '40', 'đen', 1),
    (6, 'RON40DT', 'Giày Ron đen trắng', 3, '40', 'đen trắng', 1),
    (7, 'BALOA1', 'Balo mẫu', 4, NULL, NULL, 1);
