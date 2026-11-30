# API xác thực

Các response JSON ví dụ bên dưới được ghi lại trực tiếp từ API đang chạy tại
`http://localhost/quanlikho/backend/api`.

## Đăng nhập

`POST /auth/login.php`

Body JSON:

```json
{
  "ten_dang_nhap": "admin",
  "mat_khau": "<mat_khau>"
}
```

Khi thành công, server tạo session mới, đặt cookie `wms_sid` và chỉ trả thông
tin công khai. Đây là response thành công thực tế:

```json
{"success":true,"data":{"id":1,"ten_dang_nhap":"admin","ho_ten":"Quản trị viên","vai_tro":"ADMIN"},"message":"Đăng nhập thành công."}
```

Nếu thiếu trường bắt buộc, API trả HTTP 422. Đây là response thực tế khi thiếu
`mat_khau`:

```json
{"success":false,"error":{"code":"DU_LIEU_KHONG_HOP_LE","message":"Dữ liệu gửi lên không hợp lệ.","fields":{"mat_khau":["Trường này là bắt buộc."]}}}
```

Tên đăng nhập không tồn tại và mật khẩu sai cùng trả HTTP 401 với mã
`SAI_THONG_TIN_DANG_NHAP` và cùng thông báo. Tài khoản bị khóa nhưng nhập đúng
mật khẩu trả HTTP 403 `TAI_KHOAN_BI_KHOA`. Response không bao giờ có
`mat_khau` hoặc `mat_khau_hash`.

## Thông tin tài khoản hiện tại

`GET /auth/me.php`

Trả user hiện tại trong session sau khi kiểm tra lại trạng thái tài khoản trong
DB. Nếu chưa đăng nhập hoặc tài khoản đã bị khóa, trả HTTP 401. Đây là response
thực tế khi chưa đăng nhập:

```json
{"success":false,"error":{"code":"CHUA_DANG_NHAP","message":"Bạn cần đăng nhập để tiếp tục."}}
```

## Đăng xuất

`POST /auth/logout.php`

Xóa dữ liệu session phía server và hết hạn cookie `wms_sid`.

## Endpoint kiểm tra

| Method và đường dẫn | Quyền | Mục đích |
|---|---|---|
| `GET /_health/ping.php` | Công khai | Kiểm tra API đang hoạt động |
| `GET /_dev/ping_admin.php` | ADMIN | Kiểm tra guard vai trò ADMIN |
| `GET /_dev/ping_staff.php` | STAFF | Kiểm tra guard vai trò STAFF |

Các endpoint trong `/_dev/` chỉ phục vụ kiểm tra phân quyền.

## Gọi cùng origin bằng trình duyệt

Sau khi đăng nhập, gửi các request tiếp theo với `credentials: 'same-origin'`
để cookie session được trình duyệt kèm theo:

```javascript
fetch('/quanlikho/backend/api/auth/me.php', {
  credentials: 'same-origin'
}).then((response) => response.json()).then(console.log);
```
