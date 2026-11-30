# Quyết định nghiệp vụ đã chốt

| # | Vấn đề | Quyết định | Căn cứ |
|---|---|---|---|
| 1 | Nhân viên thấy nhiệm vụ nào | Mọi nhân viên thấy mọi nhiệm vụ Pending, ai nhận trước được. | 9.1 điểm 1, UC-STF-02 |
| 2 | Xuất kho khi tổng tồn không đủ | Từ chối tạo nhiệm vụ, trả danh sách mã thiếu; không xuất một phần. | 9.1 điểm 2, UC-ADM-07 |
| 3 | Nhập kho với mã sản phẩm chưa có | Admin phải tạo sản phẩm trước; mã lạ bị báo lỗi theo từng dòng. | 9.1 điểm 3, UC-ADM-08 |
| 4 | Một sản phẩm nhập vào nhiều kệ | Mỗi lần xác nhận ghi một dòng chi_tiet_nhap_kho; sản phẩm hoàn thành khi tổng các dòng bằng số lượng yêu cầu. | 9.1 điểm 4, BR-19 |
| 5 | Hoàn thành nhiệm vụ | Bắt buộc xử lý đủ số lượng, không thừa không thiếu. | 9.1 điểm 5, EX-10 |
| 6 | Quét mã kệ | Backend chỉ nhận chuỗi mã kệ (ví dụ A-01-01), tự chuẩn hóa chữ hoa và bỏ khoảng trắng; camera/QR là việc của frontend. | 9.1 điểm 6 |
| 7 | Khi nào bảng ton_kho thay đổi | Chỉ khi nhân viên bấm Hoàn thành nhiệm vụ, trong một transaction MySQL; các thao tác trước đó chỉ ghi dòng chi tiết. | STF-10 luồng thay thế, BR-27, EX-12 |
| 8 | Tách nhiệm vụ xuất | Một yêu cầu xuất sinh N nhiệm vụ, mỗi danh mục (ví, dép, giày...) một nhiệm vụ. | 2.4.2 bước 4 |
| 9 | Gợi ý vị trí lấy hàng | Tính lúc xem: kệ Pick Priority lên trước, sau đó kệ tồn nhiều hơn lên trước; mã kệ hợp lệ là mọi vị trí đang chứa sản phẩm với tồn lớn hơn 0. | 2.4.3, EX-08 |
| 10 | Biểu đồ đơn xuất theo ngày | Số nhiệm vụ XUAT đã COMPLETED, tính theo ngày hoàn thành. | 2.9.1 |
| 11 | Xóa dữ liệu | Không xóa sản phẩm và tài khoản, chỉ vô hiệu hóa (trang_thai = 0) để giữ lịch sử. | BR-07, 8.2 |
| 12 | Tồn bằng 0 | Giữ dòng ton_kho với so_luong = 0, ẩn khi hiển thị. | BR-06 |
| 13 | Chuyển kệ | Kệ nguồn phải khác kệ đích, không tạo cong_viec, ghi lịch sử loại CHUYEN_KE. | 2.5, BR-15 |
| 14 | Mã nhiệm vụ | NK-yyyymmdd-nnn (nhập), XK-yyyymmdd-nnn (xuất), nnn tăng dần trong ngày. | BR-14 |
| 15 | Kho mẫu | Dãy A, B, C; mỗi dãy 3 kệ; mỗi kệ 3 tầng = 27 vị trí, mã dạng A-01-01. | 2.1.1 |
