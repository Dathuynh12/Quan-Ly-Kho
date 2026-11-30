-- FILE: database/schema/05_phieu_nhap_xuat_chuyen.sql
-- Các phiếu phụ thuộc cong_viec hoặc nguoi_dung; chi tiết phụ thuộc thêm sản phẩm/vị trí.

-- Bảng phieu_nhap_kho lưu thông tin chung của một phiếu nhập gắn với đúng một nhiệm vụ.
CREATE TABLE phieu_nhap_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cong_viec_id BIGINT UNSIGNED NOT NULL,
    loai_nhap ENUM('HANG_MOI', 'HANG_TRA') NOT NULL,
    ghi_chu TEXT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_phieu_nhap_kho_cong_viec_id (cong_viec_id),
    CONSTRAINT fk_phieu_nhap_kho_cong_viec_id
        FOREIGN KEY (cong_viec_id) REFERENCES cong_viec (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng chi_tiet_nhap_kho ghi từng lần cất hàng; da_cap_nhat_ton cho biết tồn đã được cộng chưa.
CREATE TABLE chi_tiet_nhap_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    phieu_nhap_id BIGINT UNSIGNED NOT NULL,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    vi_tri_id BIGINT UNSIGNED NOT NULL,
    so_luong INT NOT NULL,
    nguoi_thuc_hien_id BIGINT UNSIGNED NOT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    da_cap_nhat_ton TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT chk_chi_tiet_nhap_kho_so_luong CHECK (so_luong > 0),
    CONSTRAINT fk_chi_tiet_nhap_kho_phieu_nhap_id
        FOREIGN KEY (phieu_nhap_id) REFERENCES phieu_nhap_kho (id),
    CONSTRAINT fk_chi_tiet_nhap_kho_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),
    CONSTRAINT fk_chi_tiet_nhap_kho_vi_tri_id
        FOREIGN KEY (vi_tri_id) REFERENCES vi_tri (id),
    CONSTRAINT fk_chi_tiet_nhap_kho_nguoi_thuc_hien_id
        FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng phieu_xuat_kho lưu thông tin chung của phiếu xuất và mã đơn hàng nếu có.
CREATE TABLE phieu_xuat_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cong_viec_id BIGINT UNSIGNED NOT NULL,
    ma_don_hang VARCHAR(100) NULL,
    ghi_chu TEXT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_phieu_xuat_kho_cong_viec_id (cong_viec_id),
    CONSTRAINT fk_phieu_xuat_kho_cong_viec_id
        FOREIGN KEY (cong_viec_id) REFERENCES cong_viec (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng chi_tiet_xuat_kho giữ lượng cần lấy và lượng thực lấy để đối chiếu hoàn thành.
CREATE TABLE chi_tiet_xuat_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    phieu_xuat_id BIGINT UNSIGNED NOT NULL,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    vi_tri_id BIGINT UNSIGNED NOT NULL,
    so_luong_yeu_cau INT NOT NULL,
    so_luong_thuc_nhan INT NOT NULL,
    nguoi_thuc_hien_id BIGINT UNSIGNED NOT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    da_cap_nhat_ton TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT chk_chi_tiet_xuat_kho_so_luong_thuc_nhan CHECK (so_luong_thuc_nhan > 0),
    CONSTRAINT fk_chi_tiet_xuat_kho_phieu_xuat_id
        FOREIGN KEY (phieu_xuat_id) REFERENCES phieu_xuat_kho (id),
    CONSTRAINT fk_chi_tiet_xuat_kho_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),
    CONSTRAINT fk_chi_tiet_xuat_kho_vi_tri_id
        FOREIGN KEY (vi_tri_id) REFERENCES vi_tri (id),
    CONSTRAINT fk_chi_tiet_xuat_kho_nguoi_thuc_hien_id
        FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng phieu_chuyen_ke lưu mã phiếu và người chuyển; chuyển kệ không tạo cong_viec.
CREATE TABLE phieu_chuyen_ke (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ma_phieu VARCHAR(30) NOT NULL,
    nguoi_thuc_hien_id BIGINT UNSIGNED NOT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_phieu_chuyen_ke_ma_phieu (ma_phieu),
    CONSTRAINT fk_phieu_chuyen_ke_nguoi_thuc_hien_id
        FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng chi_tiet_chuyen_ke ghi sản phẩm, kệ nguồn/đích và lượng chuyển trong từng phiếu.
CREATE TABLE chi_tiet_chuyen_ke (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    phieu_chuyen_id BIGINT UNSIGNED NOT NULL,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    vi_tri_nguon_id BIGINT UNSIGNED NOT NULL,
    vi_tri_dich_id BIGINT UNSIGNED NOT NULL,
    so_luong INT NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT chk_chi_tiet_chuyen_ke_so_luong CHECK (so_luong > 0),
    CONSTRAINT fk_chi_tiet_chuyen_ke_phieu_chuyen_id
        FOREIGN KEY (phieu_chuyen_id) REFERENCES phieu_chuyen_ke (id),
    CONSTRAINT fk_chi_tiet_chuyen_ke_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),
    CONSTRAINT fk_chi_tiet_chuyen_ke_vi_tri_nguon_id
        FOREIGN KEY (vi_tri_nguon_id) REFERENCES vi_tri (id),
    CONSTRAINT fk_chi_tiet_chuyen_ke_vi_tri_dich_id
        FOREIGN KEY (vi_tri_dich_id) REFERENCES vi_tri (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
