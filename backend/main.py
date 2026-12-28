import os
import re
from calendar import monthrange
from datetime import date, datetime, timedelta, timezone
from decimal import Decimal
from typing import Literal, Optional

import bcrypt
import mysql.connector
import jwt
from dotenv import load_dotenv
from fastapi import Depends, FastAPI, HTTPException, Query, status
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from fastapi.security import HTTPAuthorizationCredentials, HTTPBearer
from mysql.connector import IntegrityError
from pydantic import BaseModel, ConfigDict, EmailStr, Field, field_validator
from jwt import PyJWTError

load_dotenv()

JWT_SECRET = os.getenv("DIYV_JWT_SECRET", "")
JWT_ALGORITHM = "HS256"
JWT_LIFETIME = timedelta(hours=8)
BOOKING_STATUSES = ("pending", "confirmed", "cancelled", "completed")
DEFAULT_LOGO = "../images/logo_Diyv%20Photography.jpeg"

app = FastAPI(
    title="Diyv Photography API",
    description="REST API for the Diyv Photography booking and portfolio application.",
    version="1.0.0",
)

cors_origins = [
    origin.strip()
    for origin in os.getenv(
        "DIYV_CORS_ORIGINS", "http://localhost,http://127.0.0.1"
    ).split(",")
    if origin.strip()
]
app.add_middleware(
    CORSMiddleware,
    allow_origins=cors_origins,
    allow_credentials=False,
    allow_methods=["GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"],
    allow_headers=["Authorization", "Content-Type", "Accept"],
)

bearer_scheme = HTTPBearer(auto_error=False)


class StrictModel(BaseModel):
    model_config = ConfigDict(extra="forbid")


class LoginRequest(StrictModel):
    email: EmailStr
    password: str = Field(min_length=1, max_length=72)

    @field_validator("password")
    @classmethod
    def password_fits_bcrypt(cls, value: str) -> str:
        if len(value.encode("utf-8")) > 72:
            raise ValueError("Password must be no more than 72 UTF-8 bytes.")
        return value


class RegisterRequest(StrictModel):
    name: str = Field(min_length=1, max_length=120)
    email: EmailStr
    password: str = Field(min_length=8, max_length=72)

    @field_validator("name")
    @classmethod
    def name_is_not_blank(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("Name cannot be blank.")
        return cleaned

    @field_validator("password")
    @classmethod
    def password_fits_bcrypt(cls, value: str) -> str:
        if len(value.encode("utf-8")) > 72:
            raise ValueError("Password must be no more than 72 UTF-8 bytes.")
        return value


class ContactRequest(StrictModel):
    name: str = Field(min_length=1, max_length=120)
    email: EmailStr
    subject: Literal[
        "Session question", "Pricing and packages", "Custom request", "Other inquiry"
    ]
    message: str = Field(min_length=1, max_length=2000)

    @field_validator("name", "message")
    @classmethod
    def required_text_is_not_blank(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("This field cannot be blank.")
        return cleaned


class BookingRequest(StrictModel):
    service: str = Field(min_length=1, max_length=40)
    session_date: date
    phone: Optional[str] = Field(default=None, max_length=40)
    location: str = Field(min_length=1, max_length=255)
    vision: Optional[str] = Field(default=None, max_length=4000)

    @field_validator("location")
    @classmethod
    def location_is_not_blank(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("Location cannot be blank.")
        return cleaned


class ProfileRequest(StrictModel):
    name: str = Field(min_length=1, max_length=120)
    phone: Optional[str] = Field(default=None, max_length=40)
    bio: Optional[str] = Field(default=None, max_length=2000)
    password: Optional[str] = Field(default=None, min_length=8, max_length=72)

    @field_validator("name")
    @classmethod
    def name_is_not_blank(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("Name cannot be blank.")
        return cleaned

    @field_validator("password")
    @classmethod
    def optional_password_fits_bcrypt(cls, value: Optional[str]) -> Optional[str]:
        if value is not None and len(value.encode("utf-8")) > 72:
            raise ValueError("Password must be no more than 72 UTF-8 bytes.")
        return value


class BookingStatusRequest(StrictModel):
    status: Literal["pending", "confirmed", "cancelled", "completed"]


class AvailabilityRequest(StrictModel):
    unavailable: bool


class ServiceRequest(StrictModel):
    name: str = Field(min_length=1, max_length=120)
    category: str = Field(min_length=1, max_length=60)
    description: str = Field(min_length=1, max_length=4000)
    price: Optional[Decimal] = Field(default=None, gt=0, max_digits=10, decimal_places=2)
    price_note: str = Field(default="Session price", max_length=120)
    featured: bool = False
    active: bool = True

    @field_validator("name", "category", "description")
    @classmethod
    def service_text_is_not_blank(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("This field cannot be blank.")
        return cleaned


class PhotoRequest(StrictModel):
    category: str = Field(min_length=1, max_length=40)
    title: str = Field(min_length=1, max_length=120)
    caption: str = Field(default="", max_length=255)
    alt_text: str = Field(min_length=1, max_length=255)
    image_path: str = Field(min_length=1, max_length=255)
    sort_order: int = 0
    active: bool = True

    @field_validator("category", "title", "alt_text", "image_path")
    @classmethod
    def photo_text_is_not_blank(cls, value: str) -> str:
        cleaned = value.strip()
        if not cleaned:
            raise ValueError("This field cannot be blank.")
        return cleaned

    @field_validator("image_path")
    @classmethod
    def image_path_is_local(cls, value: str) -> str:
        if not re.fullmatch(
            r"\.\./images/[A-Za-z0-9_.% -]+"
            r"|\.\./uploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)",
            value,
        ):
            raise ValueError("Image path must reference an allowed local image.")
        return value


class LogoRequest(StrictModel):
    path: str = Field(min_length=1, max_length=255)


def db():
    if not JWT_SECRET or len(JWT_SECRET) < 32:
        raise HTTPException(
            status_code=500,
            detail="DIYV_JWT_SECRET must be configured with at least 32 characters.",
        )
    try:
        return mysql.connector.connect(
            host=os.getenv("DIYV_DB_HOST", "127.0.0.1"),
            port=int(os.getenv("DIYV_DB_PORT", "3306")),
            database=os.getenv("DIYV_DB_NAME", "photography_db"),
            user=os.getenv("DIYV_DB_USER", "root"),
            password=os.getenv("DIYV_DB_PASSWORD", ""),
            charset="utf8mb4",
            connection_timeout=5,
        )
    except mysql.connector.Error as error:
        raise HTTPException(
            status_code=503,
            detail="The database is unavailable. Check the MySQL service and configuration.",
        ) from error


def fetch_one(query: str, params: tuple = ()):
    connection = db()
    try:
        cursor = connection.cursor(dictionary=True)
        cursor.execute(query, params)
        return cursor.fetchone()
    finally:
        connection.close()


def fetch_all(query: str, params: tuple = ()):
    connection = db()
    try:
        cursor = connection.cursor(dictionary=True)
        cursor.execute(query, params)
        return cursor.fetchall()
    finally:
        connection.close()


def execute(query: str, params: tuple = ()) -> int:
    connection = db()
    try:
        cursor = connection.cursor()
        cursor.execute(query, params)
        connection.commit()
        return cursor.lastrowid
    finally:
        connection.close()


def issue_token(user_id: int, role: Literal["client", "admin"]) -> str:
    now = datetime.now(timezone.utc)
    return jwt.encode(
        {
            "sub": str(user_id),
            "role": role,
            "iat": now,
            "exp": now + JWT_LIFETIME,
        },
        JWT_SECRET,
        algorithm=JWT_ALGORITHM,
    )


def get_authenticated_user(
    credentials: Optional[HTTPAuthorizationCredentials] = Depends(bearer_scheme),
):
    if credentials is None or credentials.scheme.lower() != "bearer":
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="A valid Bearer token is required.",
            headers={"WWW-Authenticate": "Bearer"},
        )
    try:
        claims = jwt.decode(
            credentials.credentials, JWT_SECRET, algorithms=[JWT_ALGORITHM]
        )
        user_id = int(claims["sub"])
        role = claims["role"]
    except (PyJWTError, KeyError, TypeError, ValueError) as error:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="The access token is invalid or expired.",
            headers={"WWW-Authenticate": "Bearer"},
        ) from error

    if role == "client":
        user = fetch_one(
            "SELECT id, name, email, role, phone, bio FROM users "
            "WHERE id = %s AND role = 'client'",
            (user_id,),
        )
        source = "users"
    elif role == "admin":
        user = fetch_one(
            "SELECT id, name, email FROM admins WHERE id = %s", (user_id,)
        )
        source = "admins"
    else:
        user = None
        source = ""
    if not user:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="The account for this access token no longer exists.",
            headers={"WWW-Authenticate": "Bearer"},
        )
    user["role"] = role
    user["auth_source"] = source
    return user


def require_client(user=Depends(get_authenticated_user)):
    if user["role"] != "client":
        raise HTTPException(status_code=403, detail="A client account is required.")
    return user


def require_admin(user=Depends(get_authenticated_user)):
    if user["role"] != "admin":
        raise HTTPException(status_code=403, detail="Administrator access is required.")
    return user


def get_optional_user(
    credentials: Optional[HTTPAuthorizationCredentials] = Depends(bearer_scheme),
):
    if credentials is None:
        return None
    return get_authenticated_user(credentials)


def month_bounds(value: Optional[str], parameter_name: str):
    if value is None:
        first = date.today().replace(day=1)
        value = first.strftime("%Y-%m")
    if not re.fullmatch(r"\d{4}-(0[1-9]|1[0-2])", value):
        raise HTTPException(status_code=422, detail=f"Invalid {parameter_name}.")
    first = datetime.strptime(value, "%Y-%m").date()
    if first.month == 12:
        end = first.replace(year=first.year + 1, month=1)
    else:
        end = first.replace(month=first.month + 1)
    return value, first, end


def service_slug(name: str) -> str:
    slug = re.sub(r"[^a-z0-9]+", "-", name.strip().lower()).strip("-")
    return slug[:40].rstrip("-")


def db_conflict(error: IntegrityError):
    if error.errno == 1062:
        raise HTTPException(status_code=409, detail="A record with that value already exists.") from error
    raise error


@app.exception_handler(mysql.connector.Error)
async def mysql_error_handler(_request, _error):
    return JSONResponse(
        status_code=503,
        content={"detail": "The database is unavailable. Check the MySQL service and configuration."},
    )


@app.get("/health")
def health():
    fetch_one("SELECT 1 AS database_ready")
    return {"status": "ok", "database": "connected"}


@app.get("/public/logo")
def public_logo():
    row = fetch_one(
        "SELECT setting_value FROM site_settings WHERE setting_key = 'site_logo'"
    )
    return {"path": row["setting_value"] if row else DEFAULT_LOGO}


@app.get("/public/services")
def public_services():
    rows = fetch_all(
        "SELECT service_key, name, category, description, price, price_note, "
        "featured, active FROM services WHERE active = 1 ORDER BY id"
    )
    return {"services": rows}


@app.get("/public/photos")
def public_photos():
    rows = fetch_all(
        "SELECT category, title, caption, alt_text, image_path FROM portfolio_photos "
        "WHERE active = 1 ORDER BY sort_order, id"
    )
    return {"photos": rows}


@app.post("/auth/register", status_code=201)
def register(payload: RegisterRequest):
    email = str(payload.email).lower().strip()
    password_hash = bcrypt.hashpw(payload.password.encode(), bcrypt.gensalt()).decode()
    try:
        user_id = execute(
            "INSERT INTO users (name, email, password_hash) VALUES (%s, %s, %s)",
            (payload.name.strip(), email, password_hash),
        )
    except IntegrityError as error:
        if error.errno == 1062:
            raise HTTPException(
                status_code=409,
                detail="An account with that email address already exists.",
            ) from error
        raise
    return {"created": True, "id": user_id}


@app.post("/auth/client/login")
def client_login(payload: LoginRequest):
    row = fetch_one(
        "SELECT id, name, email, password_hash, role, phone, bio FROM users "
        "WHERE email = %s AND role = 'client'",
        (str(payload.email).lower().strip(),),
    )
    if not row or not bcrypt.checkpw(
        payload.password.encode(), row["password_hash"].encode()
    ):
        raise HTTPException(status_code=401, detail="Email or password is incorrect.")
    row.pop("password_hash", None)
    row["auth_source"] = "users"
    row["access_token"] = issue_token(row["id"], "client")
    row["token_type"] = "bearer"
    return row


@app.post("/auth/admin/login")
def admin_login(payload: LoginRequest):
    row = fetch_one(
        "SELECT id, name, email, password_hash FROM admins WHERE email = %s",
        (str(payload.email).lower().strip(),),
    )
    if not row or not bcrypt.checkpw(
        payload.password.encode(), row["password_hash"].encode()
    ):
        raise HTTPException(status_code=401, detail="Admin email or password is incorrect.")
    row.pop("password_hash", None)
    row["role"] = "admin"
    row["auth_source"] = "admins"
    row["access_token"] = issue_token(row["id"], "admin")
    row["token_type"] = "bearer"
    return row


@app.get("/auth/me")
def read_current_user(user=Depends(get_authenticated_user)):
    return user


@app.get("/availability")
def availability(
    month: Optional[str] = Query(default=None),
    date_value: Optional[date] = Query(default=None, alias="date"),
):
    if month is not None:
        month_value, first, end = month_bounds(month, "month")
        booked = fetch_all(
            "SELECT session_date FROM bookings WHERE session_date >= %s "
            "AND session_date < %s AND status IN ('pending', 'confirmed')",
            (first, end),
        )
        blocked = fetch_all(
            "SELECT blocked_date FROM booking_date_blocks WHERE blocked_date >= %s "
            "AND blocked_date < %s",
            (first, end),
        )
        booked_dates = {row["session_date"].isoformat() for row in booked}
        blocked_dates = {row["blocked_date"].isoformat() for row in blocked}
        dates = {}
        for day_number in range(1, monthrange(first.year, first.month)[1] + 1):
            day = first.replace(day=day_number)
            value = day.isoformat()
            if day < date.today():
                state = "past"
            elif value in booked_dates:
                state = "booked"
            elif value in blocked_dates:
                state = "closed"
            else:
                state = "available"
            dates[value] = state
        return {"month": month_value, "dates": dates}
    if date_value is None:
        raise HTTPException(status_code=422, detail="Provide a valid date or month.")
    row = fetch_one(
        "SELECT "
        "(SELECT COUNT(*) FROM bookings WHERE session_date = %s "
        "AND status IN ('pending', 'confirmed')) AS bookings, "
        "(SELECT COUNT(*) FROM booking_date_blocks WHERE blocked_date = %s) AS blocks",
        (date_value, date_value),
    )
    if date_value < date.today():
        state = "past"
    elif int(row["bookings"]) > 0:
        state = "booked"
    elif int(row["blocks"]) > 0:
        state = "closed"
    else:
        state = "available"
    return {"available": state == "available", "status": state}


@app.post("/contact", status_code=201)
def submit_contact(
    payload: ContactRequest, user=Depends(get_optional_user)
):
    user_id = user["id"] if user and user["role"] == "client" else None
    message_id = execute(
        "INSERT INTO contact_messages (user_id, name, email, subject, message) "
        "VALUES (%s, %s, %s, %s, %s)",
        (
            user_id,
            payload.name.strip(),
            str(payload.email).lower().strip(),
            payload.subject,
            payload.message.strip(),
        ),
    )
    return {"created": True, "id": message_id}


@app.post("/bookings", status_code=201)
def create_booking(payload: BookingRequest, user=Depends(require_client)):
    if payload.session_date < date.today():
        raise HTTPException(status_code=422, detail="Booking dates must be today or later.")
    service = fetch_one(
        "SELECT service_key FROM services WHERE service_key = %s AND active = 1",
        (payload.service,),
    )
    if not service:
        raise HTTPException(status_code=422, detail="Choose an available photography service.")

    connection = db()
    lock_name = "booking-" + payload.session_date.isoformat()
    acquired = False
    try:
        cursor = connection.cursor(dictionary=True)
        cursor.execute("SELECT GET_LOCK(%s, 5) AS lock_acquired", (lock_name,))
        acquired = bool(cursor.fetchone()["lock_acquired"])
        if not acquired:
            raise HTTPException(
                status_code=503, detail="The booking date is busy. Please try again."
            )
        cursor.execute(
            "SELECT "
            "(SELECT COUNT(*) FROM bookings WHERE session_date = %s "
            "AND status IN ('pending', 'confirmed')) + "
            "(SELECT COUNT(*) FROM booking_date_blocks WHERE blocked_date = %s) "
            "AS unavailable",
            (payload.session_date, payload.session_date),
        )
        if int(cursor.fetchone()["unavailable"]) > 0:
            raise HTTPException(
                status_code=409,
                detail="That date is unavailable. Please choose another date.",
            )
        cursor.execute(
            "SELECT name, email FROM users WHERE id = %s AND role = 'client'",
            (user["id"],),
        )
        account = cursor.fetchone()
        if not account:
            raise HTTPException(status_code=401, detail="The client account no longer exists.")
        cursor.execute(
            "INSERT INTO bookings "
            "(user_id, customer_name, customer_email, phone, service, session_date, location, vision) "
            "VALUES (%s, %s, %s, %s, %s, %s, %s, %s)",
            (
                user["id"],
                account["name"],
                account["email"],
                payload.phone or None,
                payload.service,
                payload.session_date,
                payload.location.strip(),
                payload.vision.strip() if payload.vision else None,
            ),
        )
        booking_id = cursor.lastrowid
        connection.commit()
        return {"created": True, "id": booking_id}
    finally:
        if acquired:
            cursor.execute("SELECT RELEASE_LOCK(%s)", (lock_name,))
        connection.close()


def list_user_bookings(user_id: int):
    rows = fetch_all(
        "SELECT * FROM bookings WHERE user_id = %s ORDER BY created_at DESC",
        (user_id,),
    )
    return {"bookings": rows}


@app.get("/users/me/bookings")
def my_bookings(user=Depends(require_client)):
    return list_user_bookings(user["id"])


@app.get("/users/{user_id}/bookings")
def user_bookings(user_id: int, user=Depends(require_client)):
    if user_id != user["id"]:
        raise HTTPException(status_code=403, detail="You can only view your own bookings.")
    return list_user_bookings(user["id"])


@app.delete("/bookings/{booking_id}")
def cancel_booking(booking_id: int, user=Depends(require_client)):
    row = fetch_one(
        "SELECT id, status FROM bookings WHERE id = %s AND user_id = %s",
        (booking_id, user["id"]),
    )
    if not row:
        raise HTTPException(status_code=404, detail="Booking not found.")
    if row["status"] not in ("pending", "confirmed"):
        raise HTTPException(
            status_code=409, detail="Only pending or confirmed bookings can be cancelled."
        )
    execute(
        "UPDATE bookings SET status = 'cancelled' WHERE id = %s AND user_id = %s",
        (booking_id, user["id"]),
    )
    return {"cancelled": True, "id": booking_id}


@app.get("/services/names")
def service_names():
    rows = fetch_all("SELECT service_key, name FROM services ORDER BY id")
    return {"services": rows}


def update_profile(user_id: int, payload: ProfileRequest):
    if payload.password:
        password_hash = bcrypt.hashpw(payload.password.encode(), bcrypt.gensalt()).decode()
        execute(
            "UPDATE users SET name = %s, phone = %s, bio = %s, password_hash = %s "
            "WHERE id = %s AND role = 'client'",
            (payload.name.strip(), payload.phone or None, payload.bio or None, password_hash, user_id),
        )
    else:
        execute(
            "UPDATE users SET name = %s, phone = %s, bio = %s "
            "WHERE id = %s AND role = 'client'",
            (payload.name.strip(), payload.phone or None, payload.bio or None, user_id),
        )
    return {"updated": True, "user": fetch_one(
        "SELECT id, name, email, role, phone, bio FROM users WHERE id = %s AND role = 'client'",
        (user_id,),
    )}


@app.put("/users/me/profile")
def update_my_profile(payload: ProfileRequest, user=Depends(require_client)):
    updated = update_profile(user["id"], payload)
    if updated["user"] is None:
        raise HTTPException(status_code=404, detail="Account not found.")
    return updated


@app.put("/users/{user_id}/profile")
def update_user_profile(user_id: int, payload: ProfileRequest, user=Depends(require_client)):
    if user_id != user["id"]:
        raise HTTPException(status_code=403, detail="You can only update your own profile.")
    return update_my_profile(payload, user)


@app.patch("/admin/bookings/{booking_id}")
def update_booking_status(
    booking_id: int,
    payload: BookingStatusRequest,
    _admin=Depends(require_admin),
):
    row = fetch_one(
        "SELECT id, session_date FROM bookings WHERE id = %s", (booking_id,)
    )
    if not row:
        raise HTTPException(status_code=404, detail="Booking not found.")
    if payload.status not in ("pending", "confirmed"):
        execute(
            "UPDATE bookings SET status = %s WHERE id = %s",
            (payload.status, booking_id),
        )
        return {"updated": True, "id": booking_id, "status": payload.status}

    connection = db()
    lock_name = "booking-" + row["session_date"].isoformat()
    acquired = False
    try:
        cursor = connection.cursor(dictionary=True)
        cursor.execute("SELECT GET_LOCK(%s, 5) AS lock_acquired", (lock_name,))
        acquired = bool(cursor.fetchone()["lock_acquired"])
        if not acquired:
            raise HTTPException(status_code=503, detail="That booking date is busy. Please try again.")
        cursor.execute(
            "SELECT "
            "(SELECT COUNT(*) FROM booking_date_blocks WHERE blocked_date = %s) + "
            "(SELECT COUNT(*) FROM bookings WHERE session_date = %s "
            "AND status IN ('pending', 'confirmed') AND id <> %s) AS unavailable",
            (row["session_date"], row["session_date"], booking_id),
        )
        if int(cursor.fetchone()["unavailable"]) > 0:
            raise HTTPException(
                status_code=409,
                detail="That date is unavailable or already has another active booking.",
            )
        cursor.execute(
            "UPDATE bookings SET status = %s WHERE id = %s",
            (payload.status, booking_id),
        )
        connection.commit()
    finally:
        if acquired:
            cursor.execute("SELECT RELEASE_LOCK(%s)", (lock_name,))
        connection.close()
    return {"updated": True, "id": booking_id, "status": payload.status}


@app.put("/admin/availability/{blocked_date}")
def update_availability(
    blocked_date: date,
    payload: AvailabilityRequest,
    _admin=Depends(require_admin),
):
    if blocked_date < date.today():
        raise HTTPException(status_code=422, detail="Only today or a future date can be changed.")
    connection = db()
    lock_name = "booking-" + blocked_date.isoformat()
    acquired = False
    try:
        cursor = connection.cursor(dictionary=True)
        cursor.execute("SELECT GET_LOCK(%s, 5) AS lock_acquired", (lock_name,))
        acquired = bool(cursor.fetchone()["lock_acquired"])
        if not acquired:
            raise HTTPException(status_code=503, detail="That date could not be updated right now.")
        if payload.unavailable:
            cursor.execute(
                "SELECT COUNT(*) AS active_bookings FROM bookings WHERE session_date = %s "
                "AND status IN ('pending', 'confirmed')",
                (blocked_date,),
            )
            if int(cursor.fetchone()["active_bookings"]) > 0:
                raise HTTPException(
                    status_code=409,
                    detail="This date already has an active booking and cannot be blocked.",
                )
            cursor.execute(
                "INSERT IGNORE INTO booking_date_blocks (blocked_date) VALUES (%s)",
                (blocked_date,),
            )
        else:
            cursor.execute(
                "DELETE FROM booking_date_blocks WHERE blocked_date = %s",
                (blocked_date,),
            )
        connection.commit()
        return {"date": blocked_date, "unavailable": payload.unavailable}
    finally:
        if acquired:
            cursor.execute("SELECT RELEASE_LOCK(%s)", (lock_name,))
        connection.close()


@app.get("/admin/dashboard")
def admin_dashboard(
    booking_month: Optional[str] = Query(default=None),
    report_month: Optional[str] = Query(default=None),
    report_status: Optional[Literal["pending", "confirmed", "cancelled", "completed"]] = None,
    report_service: Optional[str] = None,
    booking_date: Optional[date] = None,
    month: Optional[str] = Query(default=None),
    _admin=Depends(require_admin),
):
    booking_month_value, booking_start, booking_end = month_bounds(
        booking_month, "booking_month"
    )
    report_month_value, report_start, report_end = month_bounds(
        report_month, "report_month"
    )
    calendar_month_value, calendar_start, calendar_end = month_bounds(month, "month")

    services = fetch_all("SELECT service_key, name FROM services ORDER BY id")
    service_names = {row["service_key"]: row["name"] for row in services}
    if report_service and report_service not in service_names:
        raise HTTPException(status_code=422, detail="Choose a valid service filter.")

    count_rows = fetch_one(
        "SELECT COUNT(*) AS total, "
        "SUM(status = 'pending') AS pending, "
        "SUM(status = 'confirmed') AS confirmed, "
        "SUM(status = 'completed') AS completed, "
        "SUM(status = 'cancelled') AS cancelled FROM bookings"
    )
    summary = {key: int(count_rows[key] or 0) for key in ("total", "pending", "confirmed", "completed", "cancelled")}
    client_count = fetch_one("SELECT COUNT(*) AS count FROM users WHERE role = 'client'")["count"]
    messages = fetch_all(
        "SELECT name, email, subject, message, created_at FROM contact_messages "
        "ORDER BY created_at DESC LIMIT 100"
    )
    accounts = fetch_all(
        "SELECT id, name, email, role, phone, created_at FROM users "
        "WHERE role = 'client' ORDER BY created_at DESC"
    )
    recent_bookings = fetch_all(
        "SELECT b.*, u.email AS account_email FROM bookings b "
        "LEFT JOIN users u ON u.id = b.user_id ORDER BY b.created_at DESC LIMIT 6"
    )

    manager_bookings = fetch_all(
        "SELECT b.*, s.price AS service_price FROM bookings b "
        "LEFT JOIN services s ON s.service_key = b.service "
        "WHERE b.session_date >= %s AND b.session_date < %s "
        "ORDER BY b.session_date DESC, b.created_at DESC",
        (booking_start, booking_end),
    )
    manager_value = sum(
        (Decimal(row["service_price"] or 0) for row in manager_bookings if row["status"] != "cancelled"),
        Decimal(0),
    )

    today = date.today()
    six_months_start = (today.replace(day=1) - timedelta(days=150)).replace(day=1)
    monthly_rows = fetch_all(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS booking_count "
        "FROM bookings WHERE created_at >= %s GROUP BY DATE_FORMAT(created_at, '%Y-%m')",
        (six_months_start,),
    )
    monthly_counts = {row["month_key"]: int(row["booking_count"]) for row in monthly_rows}
    monthly_activity = []
    for month_offset in range(5, -1, -1):
        month_start = (today.replace(day=1) - timedelta(days=month_offset * 30)).replace(day=1)
        key = month_start.strftime("%Y-%m")
        monthly_activity.append(
            {"label": month_start.strftime("%b"), "count": monthly_counts.get(key, 0)}
        )
    highest_monthly_count = max([row["count"] for row in monthly_activity] + [1])

    report_conditions = ["b.session_date >= %s", "b.session_date < %s"]
    report_params = [report_start, report_end]
    if report_status:
        report_conditions.append("b.status = %s")
        report_params.append(report_status)
    if report_service:
        report_conditions.append("b.service = %s")
        report_params.append(report_service)
    report_where = " AND ".join(report_conditions)
    report_status_rows = fetch_all(
        f"SELECT b.status, COUNT(*) AS booking_count FROM bookings b "
        f"WHERE {report_where} GROUP BY b.status",
        tuple(report_params),
    )
    report_status_counts = {state: 0 for state in BOOKING_STATUSES}
    for row in report_status_rows:
        report_status_counts[row["status"]] = int(row["booking_count"])
    report_total = sum(report_status_counts.values())
    report_service_rows = fetch_all(
        f"SELECT b.service, COUNT(*) AS booking_count FROM bookings b "
        f"WHERE {report_where} GROUP BY b.service "
        "ORDER BY booking_count DESC, b.service",
        tuple(report_params),
    )
    report_bookings = fetch_all(
        f"SELECT b.*, s.price AS service_price FROM bookings b "
        f"LEFT JOIN services s ON s.service_key = b.service "
        f"WHERE {report_where} ORDER BY b.session_date DESC, b.created_at DESC",
        tuple(report_params),
    )
    report_value = sum(
        (Decimal(row["service_price"] or 0) for row in report_bookings if row["status"] != "cancelled"),
        Decimal(0),
    )
    print_rows = []
    if booking_date is not None:
        print_rows = fetch_all(
            "SELECT customer_name, customer_email, phone, service, session_date, location, status "
            "FROM bookings WHERE session_date = %s ORDER BY created_at, id",
            (booking_date,),
        )

    calendar_bookings = fetch_all(
        "SELECT customer_name, customer_email, service, session_date, status FROM bookings "
        "WHERE session_date >= %s AND session_date < %s ORDER BY session_date, created_at",
        (calendar_start, calendar_end),
    )
    active_dates = sorted(
        {
            row["session_date"].isoformat()
            for row in calendar_bookings
            if row["status"] in ("pending", "confirmed")
        }
    )
    blocked_dates = fetch_all(
        "SELECT blocked_date FROM booking_date_blocks "
        "WHERE blocked_date >= %s AND blocked_date < %s ORDER BY blocked_date",
        (calendar_start, calendar_end),
    )

    return {
        "service_names": service_names,
        "summary": summary,
        "client_count": int(client_count),
        "message_count": len(messages),
        "recent_bookings": recent_bookings,
        "booking_month": booking_month_value,
        "manager_bookings": manager_bookings,
        "manager_booking_count": len(manager_bookings),
        "manager_booking_value": manager_value,
        "accounts": accounts,
        "messages": messages,
        "monthly_activity": monthly_activity,
        "highest_monthly_count": highest_monthly_count,
        "report_month": report_month_value,
        "report_status_counts": report_status_counts,
        "report_total": report_total,
        "report_booking_value": report_value,
        "report_service_rows": report_service_rows,
        "report_bookings": report_bookings,
        "booking_date": booking_date,
        "booking_print_rows": print_rows,
        "calendar_month": calendar_month_value,
        "calendar_bookings": calendar_bookings,
        "active_booking_dates": active_dates,
        "blocked_dates": [row["blocked_date"].isoformat() for row in blocked_dates],
    }


@app.get("/admin/content")
def admin_content(_admin=Depends(require_admin)):
    services = fetch_all("SELECT * FROM services ORDER BY id")
    photos = fetch_all("SELECT * FROM portfolio_photos ORDER BY sort_order, id")
    logo = fetch_one(
        "SELECT setting_value FROM site_settings WHERE setting_key = 'site_logo'"
    )
    return {
        "services": services,
        "photos": photos,
        "logo_path": logo["setting_value"] if logo else DEFAULT_LOGO,
    }


@app.post("/admin/services", status_code=201)
def create_service(payload: ServiceRequest, _admin=Depends(require_admin)):
    key = service_slug(payload.name)
    if not key:
        raise HTTPException(status_code=422, detail="Service name must include letters or numbers.")
    try:
        service_id = execute(
            "INSERT INTO services "
            "(service_key, name, category, description, price, price_note, featured, active) "
            "VALUES (%s, %s, %s, %s, %s, %s, %s, %s)",
            (
                key,
                payload.name.strip(),
                payload.category.strip(),
                payload.description.strip(),
                payload.price,
                payload.price_note.strip(),
                payload.featured,
                payload.active,
            ),
        )
    except IntegrityError as error:
        db_conflict(error)
    return {"created": True, "id": service_id, "service_key": key}


@app.put("/admin/services/{service_id}")
def update_service(service_id: int, payload: ServiceRequest, _admin=Depends(require_admin)):
    exists = fetch_one("SELECT id FROM services WHERE id = %s", (service_id,))
    if not exists:
        raise HTTPException(status_code=404, detail="Service not found.")
    execute(
        "UPDATE services SET name = %s, category = %s, description = %s, price = %s, "
        "price_note = %s, featured = %s, active = %s WHERE id = %s",
        (
            payload.name.strip(),
            payload.category.strip(),
            payload.description.strip(),
            payload.price,
            payload.price_note.strip(),
            payload.featured,
            payload.active,
            service_id,
        ),
    )
    return {"updated": True, "id": service_id}


@app.delete("/admin/services/{service_id}")
def delete_service(service_id: int, _admin=Depends(require_admin)):
    row = fetch_one("SELECT id FROM services WHERE id = %s", (service_id,))
    if not row:
        raise HTTPException(status_code=404, detail="Service not found.")
    execute("DELETE FROM services WHERE id = %s", (service_id,))
    return {"deleted": True, "id": service_id}


@app.post("/admin/photos", status_code=201)
def create_photo(payload: PhotoRequest, _admin=Depends(require_admin)):
    try:
        photo_id = execute(
            "INSERT INTO portfolio_photos "
            "(category, title, caption, alt_text, image_path, sort_order, active) "
            "VALUES (%s, %s, %s, %s, %s, %s, %s)",
            (
                payload.category.strip().lower(),
                payload.title.strip(),
                payload.caption.strip(),
                payload.alt_text.strip(),
                payload.image_path,
                payload.sort_order,
                payload.active,
            ),
        )
    except IntegrityError as error:
        db_conflict(error)
    return {"created": True, "id": photo_id}


@app.put("/admin/photos/{photo_id}")
def update_photo(photo_id: int, payload: PhotoRequest, _admin=Depends(require_admin)):
    row = fetch_one("SELECT id FROM portfolio_photos WHERE id = %s", (photo_id,))
    if not row:
        raise HTTPException(status_code=404, detail="Portfolio photo not found.")
    try:
        execute(
            "UPDATE portfolio_photos SET category = %s, title = %s, caption = %s, "
            "alt_text = %s, image_path = %s, sort_order = %s, active = %s WHERE id = %s",
            (
                payload.category.strip().lower(),
                payload.title.strip(),
                payload.caption.strip(),
                payload.alt_text.strip(),
                payload.image_path,
                payload.sort_order,
                payload.active,
                photo_id,
            ),
        )
    except IntegrityError as error:
        db_conflict(error)
    return {"updated": True, "id": photo_id}


@app.delete("/admin/photos/{photo_id}")
def delete_photo(photo_id: int, _admin=Depends(require_admin)):
    row = fetch_one("SELECT id FROM portfolio_photos WHERE id = %s", (photo_id,))
    if not row:
        raise HTTPException(status_code=404, detail="Portfolio photo not found.")
    execute("DELETE FROM portfolio_photos WHERE id = %s", (photo_id,))
    return {"deleted": True, "id": photo_id}


@app.put("/admin/logo")
def update_logo(payload: LogoRequest, _admin=Depends(require_admin)):
    if not re.fullmatch(r"\.\./uploads/logos/[a-f0-9]{32}\.(jpg|png|webp)", payload.path):
        raise HTTPException(status_code=422, detail="Choose a valid uploaded logo path.")
    execute(
        "INSERT INTO site_settings (setting_key, setting_value) VALUES ('site_logo', %s) "
        "ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
        (payload.path,),
    )
    return {"updated": True, "path": payload.path}


@app.delete("/admin/logo")
def reset_logo(_admin=Depends(require_admin)):
    execute("DELETE FROM site_settings WHERE setting_key = 'site_logo'")
    return {"updated": True, "path": DEFAULT_LOGO}
