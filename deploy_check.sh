#!/usr/bin/env bash
#
# deploy_check.sh — Church Quiz Project: File Checker + Deploy Runner
# =====================================================================
# Usage (run from the Laravel project root, where artisan file lives):
#
#   chmod +x deploy_check.sh
#
#   ./deploy_check.sh check         # Only check files, don't run anything
#   ./deploy_check.sh first-deploy  # Check files, then run FIRST deploy commands
#   ./deploy_check.sh optimize      # Run POST-UPDATE optimize commands only
#   ./deploy_check.sh full          # Check + first-deploy + optimize (everything)
#
# If no argument is given, it defaults to "check".
#
# The script STOPS immediately if any required file is missing (unless
# you pass --force), and STOPS immediately if any shell command fails,
# printing exactly which command failed so you can fix it before retrying.
# =====================================================================

set -uo pipefail

# ---------------------------------------------------------------------
# Colors
# ---------------------------------------------------------------------
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
BOLD='\033[1m'
NC='\033[0m' # No Color

MODE="${1:-check}"
FORCE=false
for arg in "$@"; do
    if [[ "$arg" == "--force" ]]; then
        FORCE=true
    fi
done

ERRORS_FOUND=0
MISSING_FILES=()

# ---------------------------------------------------------------------
# Sanity check: are we in a Laravel project root?
# ---------------------------------------------------------------------
if [[ ! -f "artisan" ]]; then
    echo -e "${RED}${BOLD}✗ خطأ: ملف 'artisan' غير موجود في المجلد الحالي.${NC}"
    echo -e "${YELLOW}شغّل السكريبت ده من داخل مجلد المشروع الرئيسي (اللي فيه artisan).${NC}"
    exit 1
fi

echo -e "${BLUE}${BOLD}=============================================${NC}"
echo -e "${BLUE}${BOLD}  Church Quiz — File Check & Deploy Script${NC}"
echo -e "${BLUE}${BOLD}=============================================${NC}"
echo ""

# ---------------------------------------------------------------------
# List of required plain files (exact path)
# ---------------------------------------------------------------------
REQUIRED_FILES=(
    # Env / Config
    ".env"
    "config/quiz.php"
    "tailwind.config.js"

    # Enums
    "app/Enums/QuestionType.php"
    "app/Enums/AttemptStatus.php"
    "app/Enums/QuizStatus.php"

    # Contracts
    "app/Contracts/QuestionEvaluator.php"

    # Models
    "app/Models/User.php"
    "app/Models/Setting.php"
    "app/Models/Quiz.php"
    "app/Models/Prize.php"
    "app/Models/Question.php"
    "app/Models/QuestionOption.php"
    "app/Models/QuizAttempt.php"
    "app/Models/AttemptAnswer.php"

    # DTOs
    "app/DTOs/ImportResult.php"

    # Services
    "app/Services/SettingsService.php"
    "app/Services/DeviceFingerprintService.php"
    "app/Services/JsonQuestionImporter.php"
    "app/Services/QuizEngineService.php"
    "app/Services/LeaderboardService.php"
    "app/Services/Evaluators/McqEvaluator.php"
    "app/Services/Evaluators/QuestionEvaluatorFactory.php"

    # Actions
    "app/Actions/DisqualifyAttemptAction.php"

    # Middleware
    "app/Http/Middleware/EnsureAdminIsActive.php"
    "app/Http/Middleware/RequireClientFingerprint.php"
    "app/Http/Middleware/CheckMaintenanceMode.php"

    # Controllers
    "app/Http/Controllers/Controller.php"
    "app/Http/Controllers/Admin/AdminLogoutController.php"

    # Providers
    "app/Providers/AppServiceProvider.php"

    # Bootstrap
    "bootstrap/app.php"

    # Livewire Forms
    "app/Livewire/Forms/QuizForm.php"

    # Livewire Public Components
    "app/Livewire/Public/Home.php"
    "app/Livewire/Public/QuizPlay.php"
    "app/Livewire/Public/Leaderboard.php"

    # Livewire Admin Components
    "app/Livewire/Admin/Auth/AdminLogin.php"
    "app/Livewire/Admin/Overview/OverviewDashboard.php"
    "app/Livewire/Admin/Quizzes/ManageQuizzes.php"
    "app/Livewire/Admin/Questions/ManageQuestions.php"
    "app/Livewire/Admin/Prizes/ManagePrizes.php"
    "app/Livewire/Admin/History/AttemptHistory.php"
    "app/Livewire/Admin/Settings/ManageSettings.php"

    # Layouts
    "resources/views/layouts/app.blade.php"
    "resources/views/layouts/admin.blade.php"
    "resources/views/layouts/admin-guest.blade.php"

    # Public Views
    "resources/views/livewire/public/home.blade.php"
    "resources/views/livewire/public/quiz-play.blade.php"
    "resources/views/livewire/public/leaderboard.blade.php"

    # Admin Views
    "resources/views/livewire/admin/auth/admin-login.blade.php"
    "resources/views/livewire/admin/overview/overview-dashboard.blade.php"
    "resources/views/livewire/admin/quizzes/manage-quizzes.blade.php"
    "resources/views/livewire/admin/questions/manage-questions.blade.php"
    "resources/views/livewire/admin/prizes/manage-prizes.blade.php"
    "resources/views/livewire/admin/history/attempt-history.blade.php"
    "resources/views/livewire/admin/settings/manage-settings.blade.php"

    # JS / CSS
    "resources/js/app.js"
    "resources/js/fingerprint.js"
    "resources/css/app.css"

    # Routes
    "routes/web.php"
    "routes/console.php"

    # Seeders
    "database/seeders/AdminUserSeeder.php"
    "database/seeders/SettingsSeeder.php"
    "database/seeders/SampleQuizSeeder.php"
    "database/seeders/DatabaseSeeder.php"
)

# ---------------------------------------------------------------------
# Migrations — filenames carry a timestamp prefix we can't predict,
# so we check by suffix pattern instead of an exact path.
# ---------------------------------------------------------------------
MIGRATION_SUFFIXES=(
    "create_users_table"
    "create_settings_table"
    "create_quizzes_table"
    "create_prizes_table"
    "create_questions_table"
    "create_question_options_table"
    "create_quiz_attempts_table"
    "create_attempt_answers_table"
    "create_cache_table"
)

# Tables that may be created EITHER as their own migration file OR combined
# inside another migration file (Laravel 11 ships "sessions" bundled inside
# the default create_users_table migration). We check by file CONTENT
# (grep for Schema::create('table_name') across every migration file),
# not by filename, so either layout passes the check correctly.
CONTENT_CHECK_TABLES=(
    "sessions"
)

# ---------------------------------------------------------------------
# Check plain files
# ---------------------------------------------------------------------
echo -e "${BOLD}1) فحص الملفات الأساسية...${NC}"
echo ""

for file in "${REQUIRED_FILES[@]}"; do
    if [[ -f "$file" ]]; then
        echo -e "  ${GREEN}✓${NC} $file"
    else
        echo -e "  ${RED}✗ مفقود:${NC} $file"
        MISSING_FILES+=("$file")
        ((ERRORS_FOUND++))
    fi
done

echo ""
echo -e "${BOLD}2) فحص ملفات الـ Migrations...${NC}"
echo ""

for suffix in "${MIGRATION_SUFFIXES[@]}"; do
    MATCH=$(find database/migrations -maxdepth 1 -type f -name "*_${suffix}.php" 2>/dev/null | head -n 1)
    if [[ -n "$MATCH" ]]; then
        echo -e "  ${GREEN}✓${NC} $MATCH"
    else
        echo -e "  ${RED}✗ مفقود (migration):${NC} *_${suffix}.php"
        MISSING_FILES+=("migration:${suffix}")
        ((ERRORS_FOUND++))
    fi
done

# Content-based check: table may be created inside ANY migration file
# (e.g. "sessions" bundled inside Laravel 11's default create_users_table.php),
# not necessarily in its own dedicated file.
for table in "${CONTENT_CHECK_TABLES[@]}"; do
    MATCH=$(grep -rl "Schema::create('${table}'" database/migrations/ 2>/dev/null | head -n 1)
    if [[ -z "$MATCH" ]]; then
        MATCH=$(grep -rl "Schema::create(\"${table}\"" database/migrations/ 2>/dev/null | head -n 1)
    fi
    if [[ -n "$MATCH" ]]; then
        echo -e "  ${GREEN}✓${NC} جدول '${table}' موجود داخل: $MATCH"
    else
        echo -e "  ${RED}✗ مفقود (table):${NC} لا يوجد أي migration بينشئ جدول '${table}'"
        MISSING_FILES+=("table:${table}")
        ((ERRORS_FOUND++))
    fi
done

echo ""
echo -e "${BLUE}${BOLD}=============================================${NC}"

if [[ $ERRORS_FOUND -gt 0 ]]; then
    echo -e "${RED}${BOLD}  النتيجة: فيه ${ERRORS_FOUND} ملف/ملفات ناقصة!${NC}"
    echo -e "${BLUE}${BOLD}=============================================${NC}"
    echo ""
    echo -e "${YELLOW}الملفات الناقصة:${NC}"
    for m in "${MISSING_FILES[@]}"; do
        echo -e "  - $m"
    done
    echo ""

    if [[ "$FORCE" == false ]]; then
        echo -e "${RED}تم إيقاف السكريبت. ضيف الملفات الناقصة وشغّل تاني.${NC}"
        echo -e "${YELLOW}(أو شغّل بـ --force لو عايز تتجاهل التحذير وتكمل على مسؤوليتك)${NC}"
        exit 1
    else
        echo -e "${YELLOW}⚠ تم تجاهل التحذير بسبب --force، هيكمل التنفيذ...${NC}"
    fi
else
    echo -e "${GREEN}${BOLD}  النتيجة: كل الملفات موجودة ✅${NC}"
    echo -e "${BLUE}${BOLD}=============================================${NC}"
fi

echo ""

# If mode was just "check", stop here.
if [[ "$MODE" == "check" ]]; then
    echo -e "${GREEN}تم الفحص فقط (check mode). مفيش أوامر deploy اتنفذت.${NC}"
    exit 0
fi

# ---------------------------------------------------------------------
# Helper to run a command and stop immediately on failure
# ---------------------------------------------------------------------
run_cmd() {
    local description="$1"
    shift
    echo -e "${BLUE}▶ ${description}${NC}"
    echo -e "${YELLOW}  \$ $*${NC}"

    if "$@"; then
        echo -e "${GREEN}  ✓ نجح${NC}"
        echo ""
    else
        local exit_code=$?
        echo ""
        echo -e "${RED}${BOLD}✗ فشل الأمر: $*${NC}"
        echo -e "${RED}  كود الخطأ: ${exit_code}${NC}"
        echo -e "${YELLOW}  السكريبت توقف هنا. راجع الرسالة فوق، صلّح المشكلة، وشغّل السكريبت تاني.${NC}"
        exit "$exit_code"
    fi
}

# ---------------------------------------------------------------------
# FIRST DEPLOY commands
# ---------------------------------------------------------------------
run_first_deploy() {
    echo -e "${BLUE}${BOLD}=============================================${NC}"
    echo -e "${BLUE}${BOLD}  أوامر أول Deploy${NC}"
    echo -e "${BLUE}${BOLD}=============================================${NC}"
    echo ""

    run_cmd "تثبيت حزم Composer (إنتاج، بدون dev dependencies)" \
        composer install --optimize-autoloader --no-dev

    run_cmd "تثبيت حزم NPM وبناء الأصول الأمامية" \
        bash -c "npm install && npm run build"

    run_cmd "توليد مفتاح التطبيق (لو مش موجود)" \
        php artisan key:generate --force

    run_cmd "ربط storage للصور المرفوعة (الجوائز)" \
        php artisan storage:link

    run_cmd "تشغيل المايجريشن" \
        php artisan migrate --force

    run_cmd "تعبئة البيانات الأولية (أدمن + إعدادات + اختبار تجريبي)" \
        php artisan db:seed --force

    echo -e "${GREEN}${BOLD}✅ أوامر أول Deploy اتنفذت بنجاح.${NC}"
    echo ""
}

# ---------------------------------------------------------------------
# POST-UPDATE optimize commands
# ---------------------------------------------------------------------
run_optimize() {
    echo -e "${BLUE}${BOLD}=============================================${NC}"
    echo -e "${BLUE}${BOLD}  أوامر التحسين (بعد كل تحديث كود)${NC}"
    echo -e "${BLUE}${BOLD}=============================================${NC}"
    echo ""

    run_cmd "تنظيف أي كاش قديم أولاً" \
        php artisan optimize:clear

    run_cmd "تخزين الإعدادات مؤقتًا" \
        php artisan config:cache

    run_cmd "تخزين الراوتس مؤقتًا" \
        php artisan route:cache

    run_cmd "تخزين الـ Views مؤقتًا" \
        php artisan view:cache

    run_cmd "تخزين الـ Events مؤقتًا" \
        php artisan event:cache

    run_cmd "أمر التحسين الشامل" \
        php artisan optimize

    echo -e "${GREEN}${BOLD}✅ أوامر التحسين اتنفذت بنجاح.${NC}"
    echo ""
}

# ---------------------------------------------------------------------
# Dispatch based on mode
# ---------------------------------------------------------------------
case "$MODE" in
    first-deploy)
        run_first_deploy
        ;;
    optimize)
        run_optimize
        ;;
    full)
        run_first_deploy
        run_optimize
        ;;
    *)
        echo -e "${RED}وضع غير معروف: $MODE${NC}"
        echo "استخدم: check | first-deploy | optimize | full"
        exit 1
        ;;
esac

echo -e "${BLUE}${BOLD}=============================================${NC}"
echo -e "${GREEN}${BOLD}  كل حاجة تمام! المشروع جاهز.${NC}"
echo -e "${BLUE}${BOLD}=============================================${NC}"
