-- FILE: database/schema/04_cong_viec.sql
-- Tạo nhiệm vụ trước các bảng chi tiết, tiếp nhận và lịch sử của nhiệm vụ.

-- Bảng cong_viec lưu một nhiệm vụ nhập/xuất; trạng_thai và loai hỗ trợ màn hình lọc việc.
CREATE TABLE cong_viec (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_cong_viec VARCHAR(30) NOT NULL,
    loai ENUM('NHAP', 'XUAT') NOT NULL,
    tieu_de VARCHAR(255) NOT NULL,
    ghi_chu TEXT NULL,
    danh_muc_id BIGINT UNSIGNED NULL,
    trang_thai ENUM('PENDING', 'ACTIVE', 'COMPLETED') NOT NULL DEFAULT 'PENDING',
    nguoi_tao_id BIGINT UNSIGNED NOT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    hoan_thanh_luc DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cong_viec_ma_cong_viec (ma_cong_viec),
    KEY idx_cong_viec_trang_thai_loai (trang_thai, loai),
    CONSTRAINT fk_cong_viec_danh_muc_id
        FOREIGN KEY (danh_muc_id) REFERENCES danh_muc (id),
    CONSTRAINT fk_cong_viec_nguoi_tao_id
        FOREIGN KEY (nguoi_tao_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng chi_tiet_cong_viec giữ số lượng yêu cầu và đã xử lý cho mỗi mã hàng trong nhiệm vụ.
CREATE TABLE chi_tiet_cong_viec (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cong_viec_id BIGINT UNSIGNED NOT NULL,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    so_luong_yeu_cau INT NOT NULL,
    so_luong_da_xu_ly INT NOT NULL DEFAULT 0,
    trang_thai ENUM('CHUA', 'HOAN_THANH') NOT NULL DEFAULT 'CHUA',
    PRIMARY KEY (id),
    UNIQUE KEY uq_chi_tiet_cong_viec_task_product (cong_viec_id, san_pham_id),
    CONSTRAINT chk_chi_tiet_cong_viec_so_luong CHECK (so_luong_yeu_cau > 0),
    CONSTRAINT fk_chi_tiet_cong_viec_cong_viec_id
        FOREIGN KEY (cong_viec_id) REFERENCES cong_viec (id),
    CONSTRAINT fk_chi_tiet_cong_viec_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng phan_cong_cong_viec ghi nhân viên nhận nhiệm vụ; mỗi nhiệm vụ chỉ có một người nhận.
CREATE TABLE phan_cong_cong_viec (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cong_viec_id BIGINT UNSIGNED NOT NULL,
    nhan_vien_id BIGINT UNSIGNED NOT NULL,
    nhan_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_phan_cong_cong_viec_cong_viec_id (cong_viec_id),
    CONSTRAINT fk_phan_cong_cong_viec_cong_viec_id
        FOREIGN KEY (cong_viec_id) REFERENCES cong_viec (id),
    CONSTRAINT fk_phan_cong_cong_viec_nhan_vien_id
        FOREIGN KEY (nhan_vien_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng lich_su_cong_viec lưu từng lần đổi trạng thái và người thực hiện để tra lại tiến trình.
CREATE TABLE lich_su_cong_viec (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cong_viec_id BIGINT UNSIGNED NOT NULL,
    trang_thai_cu VARCHAR(20) NULL,
    trang_thai_moi VARCHAR(20) NOT NULL,
    nguoi_thuc_hien_id BIGINT UNSIGNED NOT NULL,
    thoi_gian DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ghi_chu TEXT NULL,
    PRIMARY KEY (id),
    KEY idx_lich_su_cong_viec_cong_viec_thoi_gian (cong_viec_id, thoi_gian),
    CONSTRAINT fk_lich_su_cong_viec_cong_viec_id
        FOREIGN KEY (cong_viec_id) REFERENCES cong_viec (id),
    CONSTRAINT fk_lich_su_cong_viec_nguoi_thuc_hien_id
        FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
