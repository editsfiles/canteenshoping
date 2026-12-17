# College Canteen Android App

Native Android client built with Kotlin, Jetpack Compose and Material 3. Networking uses Retrofit, OkHttp and Gson.

## Current screens

- Splash and authentication
- Student registration and forgot-password flow
- Home/menu and product browsing
- Cart and checkout
- Order list and order details
- Student profile

## Open in Android Studio

1. Open the `android_app/` directory.
2. Allow Gradle sync to complete.
3. For the Android emulator, the debug build targets the host machine at `http://10.0.2.2/Canteenshoping/`.
4. The app requires the PHP REST API to be running and the database to be configured.

## Release API configuration

Release builds must point to the deployed HTTPS service. Set these environment variables before building:

- `CANTEEN_API_BASE_URL`, ending in `/api/`
- `CANTEEN_IMAGE_BASE_URL`, ending in `/`

Example:

```powershell
$env:CANTEEN_API_BASE_URL = "https://your-domain.example/api/"
$env:CANTEEN_IMAGE_BASE_URL = "https://your-domain.example/"
.`gradlew.bat` assembleRelease
```

The release manifest disables cleartext HTTP. Only the debug manifest allows local HTTP for emulator testing. Configure a real release signing key in your private build environment; never distribute a debug-signed release APK.

## API authentication

The API requires `API_TOKEN_SECRET` on the server. Login and registration return a signed token with a 30-day expiry. The app stores this token locally and sends it with authenticated requests. Users need to sign in again after expiry or a password reset.

Do not enable HTTP body logging in production; requests include passwords and access tokens.
