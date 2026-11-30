-- FILE: database/schema/06_lich_su_dieu_chinh.sql
-- Tạo sau các bảng nền vì lịch sử và điều chỉnh liên kết sản phẩm, vị trí, người dùng, nhiệm vụ.

-- Bảng lich_su_ton_kho lưu từng giao dịch để truy ra sản phẩm, vị trí, người làm và nhiệm vụ.
CREATE TABLE lich_su_ton_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    loai_giao_dich ENUM('NHAP', 'XUAT', 'CHUYEN_KE', 'DIEU_CHINH') NOT NULL,
    vi_tri_nguon_id BIGINT UNSIGNED NULL,
    vi_tri_dich_id BIGINT UNSIGNED NULL,
    so_luong_thay_doi INT NOT NULL,
    nguoi_thuc_hien_id BIGINT UNSIGNED NOT NULL,
    cong_viec_id BIGINT UNSIGNED NULL,
    ghi_chu TEXT NULL,
    thoi_gian DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_lich_su_ton_kho_san_pham_thoi_gian (san_pham_id, thoi_gian),
    KEY idx_lich_su_ton_kho_loai_thoi_gian (loai_giao_dich, thoi_gian),
    CONSTRAINT fk_lich_su_ton_kho_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),
    CONSTRAINT fk_lich_su_ton_kho_vi_tri_nguon_id
        FOREIGN KEY (vi_tri_nguon_id) REFERENCES vi_tri (id),
    CONSTRAINT fk_lich_su_ton_kho_vi_tri_dich_id
        FOREIGN KEY (vi_tri_dich_id) REFERENCES vi_tri (id),
    CONSTRAINT fk_lich_su_ton_kho_nguoi_thuc_hien_id
        FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung (id),
    CONSTRAINT fk_lich_su_ton_kho_cong_viec_id
        FOREIGN KEY (cong_viec_id) REFERENCES cong_viec (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng dieu_chinh_ton_kho lưu số lượng trước/sau và lý do khi có nghiệp vụ điều chỉnh về sau.
CREATE TABLE dieu_chinh_ton_kho (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    san_pham_id BIGINT UNSIGNED NOT NULL,
    vi_tri_id BIGINT UNSIGNED NOT NULL,
    so_luong_truoc INT NOT NULL,
    so_luong_sau INT NOT NULL,
    ly_do VARCHAR(255) NOT NULL,
    nguoi_thuc_hien_id BIGINT UNSIGNED NOT NULL,
    tao_luc DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dieu_chinh_ton_kho_san_pham_tao_luc (san_pham_id, tao_luc),
    CONSTRAINT fk_dieu_chinh_ton_kho_san_pham_id
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),
    CONSTRAINT fk_dieu_chinh_ton_kho_vi_tri_id
        FOREIGN KEY (vi_tri_id) REFERENCES vi_tri (id),
    CONSTRAINT fk_dieu_chinh_ton_kho_nguoi_thuc_hien_id
        FOREIGN KEY (nguoi_thuc_hien_id) REFERENCES nguoi_dung (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
