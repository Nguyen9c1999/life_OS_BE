# LifeOS API — Hợp đồng đã triển khai

Base: http://127.0.0.1:8000/api/v1. Khi gọi từ Vue dev, dùng /api/v1 qua Vite proxy. Health: GET /up. JSON UTF-8, Accept: application/json. Đây là API hiện có trong source BE, không phải toàn bộ danh sách mở rộng trong API_REQUIREMENTS.md của FE.

## 1. Auth SPA

1. GET /sanctum/csrf-cookie (ngoài /api/v1), credentials include.
2. Đọc cookie XSRF-TOKEN và URL-decode, gửi header X-XSRF-TOKEN khi mutation. Cookie session HttpOnly do trình duyệt quản lý; không lưu token/password trong localStorage.
3. POST /api/v1/auth/login hoặc /auth/register. Origin/Referer phải thuộc SANCTUM_STATEFUL_DOMAINS.
4. GET /auth/me để khôi phục phiên; POST /auth/logout để kết thúc.

| Method | URL | Body |
|---|---|---|
| POST | /auth/register | name, email, password, password_confirmation |
| POST | /auth/login | email, password, remember (boolean) |
| GET | /auth/me | Không có body |
| POST | /auth/logout | Không có body |
| POST | /auth/forgot-password | email |
| POST | /auth/reset-password | email, token, password, password_confirmation |

Mật khẩu đăng ký/reset tối thiểu 8 ký tự gồm chữ và số. Name tối đa 40; email duy nhất. Auth thành công trả {data:{user:{id,name,email,...},settings:{...}}}; không trả password hoặc remember_token. Register 201, login/me 200, logout 204. Reset thành công phải login lại. Local mail driver log; cấu hình SMTP để gửi mail thật.

## 2. Response, ownership, version

- Resource: {data:{id,...,version,created_at,updated_at}}. List có data[], links và meta theo Laravel paginator.
- Nested list trả {data:[]}.
- 401 chưa đăng nhập, 403 không được phép, 404 không có/không thuộc user, 409 xung đột, 419 CSRF, 422 validation, 428 thiếu version cho workspace PUT, 429 rate limit.
- Validation: {message,errors:{field:[message]}}. FE hiển thị lỗi fields ở auth/forms và lỗi đồng bộ.
- Tất cả UUID/nested queries scoped theo user của session. Payload user_id không quyết định owner.
- If-Match hiện dùng **workspace version** từ GET /workspace, không phải version riêng trên mỗi resource. PUT /workspace bắt buộc If-Match. Các resource mutation khác nhận If-Match nếu client muốn bảo vệ concurrency; trả X-Workspace-Version sau ghi thành công.
- X-Workspace-Owner: UUID user đang hiển thị ở FE. Nếu cookie đã đổi sang tài khoản khác, server trả 409 ACCOUNT_CHANGED trước khi đọc/ghi. FE gửi header này cho workspace GET/PUT.
- Mutation transaction khóa profile theo user. Response 4xx/5xx rollback toàn bộ, không ghi dở một phần.
- Không triển khai Idempotency-Key/outbox incremental ở bản này. Habit checkin là PUT idempotent; workspace retry sau kết quả không rõ có thể trả 409 để client reload và đối chiếu.

## 3. Workspace — adapter đang được Vue sử dụng

GET /workspace trả:

```json
{"data":{"version":1,"settings":{},"goals":[],"tasks":[],"habits":[],"health":[],"meals":[],"exercises":[],"workouts":[],"workoutDraft":null,"workoutSchedules":[],"courses":[],"studySessions":[],"transactions":[],"budgets":[],"assets":[],"savings":[],"journals":[],"messages":[]},"meta":{"version":1,"user_id":"uuid"}}
```

Settings thực có name, calorieTarget, proteinTarget, waterTarget, sleepTarget, weightTarget, workoutTarget, studyTarget. Schema data.version=1 là phiên bản định dạng; meta.version là số lần ghi trên server, hai giá trị khác nhau.

PUT /workspace nhận {state:<toàn bộ data ở GET>} với If-Match: <meta.version> và X-Workspace-Owner. Trả 200 {message} và X-Workspace-Version mới. FE vẫn dùng camelCase/nhãn tiếng Việt trong snapshot; SnapshotCodec chuyển sang snake_case/enum BE. Tài khoản mới rỗng, không tự nhập demo.

Snapshot là **thay thế nội dung workspace**: UUID không còn trong snapshot được xóa trong phạm vi user. Vì vậy không gửi snapshot thiếu module hoặc tự PUT khi chưa GET/version. Tiến độ cột mốc từ snapshot được giữ như FE; API milestone riêng sẽ tự tính lại progress khi tick/xóa.

Limits: các mảng tối đa 10000 phần tử, workout exercises tối đa 100, text notes/journal tối đa 10000. Dữ liệu tài chính là integer VND; không float. File tham khảo shape: tests/Fixtures/workspace.json.

## 4. Các resource CRUD

Mỗi resource dưới đây có GET /resource, POST /resource, GET /resource/{uuid}, PATCH /resource/{uuid}, DELETE /resource/{uuid}. POST 201, PATCH 200, DELETE 204. ID create tùy chọn UUID client; ID trùng trả conflict. GET detail gồm dữ liệu con khi có.

| Resource | Fields trong API riêng (snake_case) |
|---|---|
| goals | title, area, period, deadline, priority, progress |
| tasks | title, area, date, time, status, important |
| habits | title, color (hex) |
| health-entries | date, weight, extra_calories, extra_protein, water, sleep, steps |
| meals | date, name, type, calories, protein |
| exercises | name, muscle, sets, reps, weight, rest |
| workouts | date, name, duration (phút), exercises[] |
| workout-schedules | title, weekday (1=Thứ Hai, 7=CN), time, exercise_ids[] |
| courses | title, category, description, notes, resource_url |
| study-sessions | date, course_id (nullable), minutes |
| transactions | date, name, type, category (string), amount |
| budgets | category (string), amount |
| assets | date, name, type (string), value |
| savings-goals | title, target_amount, deadline |
| journals | date, mood, wins, learned, improve, family, tomorrow |

List hỗ trợ page, per_page (1–100), q (tìm title/name), date/from/to/month cho resource có date và area/status/type/category nếu field tương ứng tồn tại. Sắp xếp mặc định mới tạo trước; chưa hỗ trợ sort tùy chọn. Không có catalog/category CRUD ở bản này; category tài chính/nhóm cơ/learning hiện là string như FE.

Enum: area=health/career/family/learning/finance; period=year/quarter/month/week/day; priority=high/medium/low; task status=todo/doing/done; transaction type=income/expense; meal type=breakfast/lunch/dinner/snack; mood=great/good/neutral/tired. Ngày YYYY-MM-DD, time HH:mm, timestamp ISO8601. Profile timezone mặc định Asia/Ho_Chi_Minh.

Workout exercises[] gồm id (UUID bài tập gốc, tùy chọn), name, muscle, sets, reps, weight, rest. Lịch sử lưu snapshot, không bị thay đổi khi sửa thư viện. sets 1–30, reps 1–200, weight 0–2000 kg, rest 0–600 giây. Mỗi bài hiện một mức tạ/reps chung cho các hiệp; chưa có endpoint ghi từng set khác nhau. Draft đang tập nằm trong workspace.workoutDraft và profiles.workout_draft.

Giới hạn sức khỏe: weight 0–500 (0=chưa cân), extra_calories 0–20000, extra_protein 0–2000, water 0–20 l, sleep 0–24 giờ, steps 0–200000. Total calories/protein = extras + meals, không cộng trùng. Health entry và journal unique theo user/date.

Finance amounts >0, tối đa 1000000000000; asset value có thể 0. Budget unique category/user, lặp hàng tháng. Savings contributions độc lập với giao dịch/tài sản; không tự cộng vào income hoặc tổng tài sản. Chưa có đa tiền tệ/lịch sử định giá.

## 5. Dữ liệu con

| Method | URL | Body |
|---|---|---|
| GET/POST | /goals/{parent}/milestones | POST title, done?, position? |
| PATCH/DELETE | /goals/{parent}/milestones/{id} | PATCH title?, done?, position? |
| GET | /goals/{parent}/history | Lịch sử cập nhật |
| GET/POST | /courses/{parent}/lessons | POST title, done?, position? |
| PATCH/DELETE | /courses/{parent}/lessons/{id} | PATCH title?, done?, position? |
| GET/POST | /savings-goals/{parent}/contributions | POST date, amount |
| PATCH/DELETE | /savings-goals/{parent}/contributions/{id} | PATCH date?, amount? |
| PUT | /habits/{id}/checkins/{date} | done (boolean) |

Habit checkin không tick tương lai theo timezone profile; gọi PUT done=true nhiều lần chỉ có một bản ghi. Tick/xóa milestone tính lại goal.progress = round(done/total*100), rỗng=0, ghi history trong transaction. Nested record phải đúng parent và user. Xóa course giữ study-session, course_id thành null.

GET/PUT/DELETE /health-entries/{YYYY-MM-DD} và /journals/{YYYY-MM-DD}: đọc/upsert/xóa một ngày. Journal yêu cầu ít nhất một câu trả lời không rỗng. Xóa health không xóa meals cùng ngày.

## 6. Profile và thống kê

GET/PATCH /profile: name, timezone và calorie_target, protein_target, water_target, sleep_target, weight_target, workout_target, study_target. Không nhận workspace_version từ client.

GET /dashboard?date=YYYY-MM-DD: tasks, tuần, tập luyện, phút học, current_best_streak, weight series, area progress, important_tasks và nutrition. Streak đếm liên tục đến hôm nay hoặc hôm qua, không phải longest trong lịch sử.

GET /finance/summary?month=YYYY-MM: income, expense, net_cash_flow, retention_rate, by_category. Income=0 → retention_rate=0; net_cash_flow có thể âm và không đại diện tổng tài sản.

## 7. Chưa triển khai

AI thực/streaming, conversation API riêng, notifications/push/scheduler, upload ảnh/meal estimation/wearable, chương/assignment/flashcards, rich text, XLSX import/export, PDF qua queue, calendar time-block, incremental/offline outbox, record history phân trang và Idempotency-Key. FE hiện vẫn tính một số biểu đồ từ workspace; Coach mô phỏng và báo cáo tuần theo quy tắc ở FE. Các endpoint mở rộng trong tài liệu yêu cầu ban đầu không được hiểu là đã tồn tại.
