<?php
declare(strict_types=1);

/**
 * Transactional application rules for voluntary accompaniment.
 * All timestamps are interpreted in APP_TIMEZONE (Asia/Tehran by default).
 */
final class AccompanimentService
{
    public function createRequest(int $requesterId, array $input): int
    {
        $movements = $input['movements'] ?? null;
        if (!is_array($movements) || $movements === [] || count($movements) > 2) {
            throw new InvalidArgumentException('حداقل یک حرکت معتبر انتخاب کن.');
        }
        $notes = trim((string) ($input['notes'] ?? ''));
        if (strlen($notes) > 500) throw new InvalidArgumentException('توضیحات بیش از حد طولانی است.');

        $normalized = [];
        foreach ($movements as $movement) {
            if (!is_array($movement)) continue;
            $direction = (string) ($movement['direction'] ?? '');
            if (!in_array($direction, ['out', 'back'], true) || isset($normalized[$direction])) {
                throw new InvalidArgumentException('نوع حرکت معتبر نیست.');
            }
            $origin = trim((string) ($movement['origin_label'] ?? ''));
            $destination = trim((string) ($movement['destination_label'] ?? ''));
            $people = filter_var($movement['people_count'] ?? null, FILTER_VALIDATE_INT);
            if ($origin === '' || $destination === '' || strlen($origin) > 255 || strlen($destination) > 255) {
                throw new InvalidArgumentException('مبدأ و مقصد هر حرکت را کامل کن.');
            }
            if ($people === false || $people < 1 || $people > 4) {
                throw new InvalidArgumentException('تعداد همراه‌جویان باید بین ۱ تا ۴ نفر باشد.');
            }
            $desiredGender = (string) ($movement['desired_companion_gender'] ?? 'any');
            if (!in_array($desiredGender, ['male', 'female', 'any'], true)) {
                throw new InvalidArgumentException('ترجیح جنسیت همراه معتبر نیست.');
            }
            $time = trim((string) ($movement['departure_time'] ?? ''));
            if (!preg_match('/^(?:[01][0-9]|2[0-3]):(?:00|10|20|30|40|50)$/', $time)) {
                throw new InvalidArgumentException('زمان حرکت باید در بازه ۲۴ ساعته و با فاصله‌های ۱۰ دقیقه‌ای انتخاب شود.');
            }
            $timezone = new DateTimeZone(date_default_timezone_get());
            $now = $this->currentDateTime($timezone);
            $today = $now->setTime(0, 0, 0);
            $departure = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $today->format('Y-m-d') . ' ' . $time, $timezone);
            $errors = DateTimeImmutable::getLastErrors();
            if (!$departure || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || $departure <= $now->modify('+30 minutes')) {
                throw new InvalidArgumentException('ساعت حرکت باید برای امروز و دست‌کم ۳۰ دقیقه بعد از زمان ثبت درخواست باشد.');
            }
            $expiry = $today->setTime(23, 59, 59);
            $originLat = filter_var($movement['origin_lat'] ?? null, FILTER_VALIDATE_FLOAT);
            $originLng = filter_var($movement['origin_lng'] ?? null, FILTER_VALIDATE_FLOAT);
            $destinationLat = filter_var($movement['destination_lat'] ?? null, FILTER_VALIDATE_FLOAT);
            $destinationLng = filter_var($movement['destination_lng'] ?? null, FILTER_VALIDATE_FLOAT);
            foreach ([[$originLat, $originLng], [$destinationLat, $destinationLng]] as [$lat, $lng]) {
                if ($lat === false || $lng === false || $lat < 38.13 || $lat > 38.36 || $lng < 48.13 || $lng > 48.47) {
                    throw new InvalidArgumentException('موقعیت مبدأ و مقصد باید در محدوده اردبیل معتبر باشد.');
                }
            }
            $normalized[$direction] = [
                'direction' => $direction, 'origin' => $origin, 'destination' => $destination,
                'desired_gender' => $desiredGender,
                'origin_lat' => $originLat, 'origin_lng' => $originLng,
                'destination_lat' => $destinationLat, 'destination_lng' => $destinationLng,
                'departure' => $departure->format('Y-m-d H:i:s'), 'people' => $people,
                'expires' => $expiry->format('Y-m-d H:i:s'),
            ];
        }
        if ($normalized === []) throw new InvalidArgumentException('حرکت انتخاب‌شده معتبر نیست.');
        if (isset($normalized['out'], $normalized['back']) && $normalized['back']['departure'] <= $normalized['out']['departure']) {
            throw new InvalidArgumentException('زمان حرکت برگشت باید بعد از حرکت رفت باشد.');
        }

        return Database::transaction(function (PDO $pdo) use ($requesterId, $notes, $normalized): int {
            // Serialize request creation per user so simultaneous submissions cannot create duplicates.
            $userLock = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
            $userLock->execute([$requesterId]);
            if (!$userLock->fetchColumn()) {
                throw new DomainException('حساب کاربری پیدا نشد.');
            }

            // A new request is allowed only after every movement in prior requests
            // has been cancelled, expired, or completed.
            $activeRequest = $pdo->prepare(
                "SELECT r.id
                 FROM accompaniment_requests r
                 WHERE r.requester_id=?
                   AND EXISTS (
                       SELECT 1
                       FROM accompaniment_movements m
                       WHERE m.request_id=r.id
                         AND m.status IN ('open','awaiting_confirmation','agreed','in_progress')
                   )
                 LIMIT 1"
            );
            $activeRequest->execute([$requesterId]);
            if ($activeRequest->fetchColumn()) {
                throw new DomainException('هنوز یک درخواست فعال داری. برای ثبت درخواست جدید، ابتدا درخواست قبلی را لغو کن یا تا پایان همه حرکت‌های آن صبر کن.');
            }

            $pendingReview = $pdo->prepare(
                "SELECT a.id FROM accompaniment_agreements a
                 LEFT JOIN accompaniment_reviews ar ON ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id
                 WHERE a.requester_id=? AND a.status='completed' AND ar.id IS NULL LIMIT 1"
            );
            $pendingReview->execute([$requesterId]);
            if ($pendingReview->fetchColumn()) {
                throw new DomainException('برای همراهی پایان‌یافته، ابتدا مبلغ داوطلبانه و امتیاز خود را ثبت کن؛ سپس می‌توانی درخواست جدید بسازی.');
            }

            $role = $pdo->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_key='seeker'");
            $role->execute([$requesterId]);
            if (!$role->fetchColumn()) throw new DomainException('حساب شما نقش همراه‌جو ندارد.');
            $code = 'PS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $pdo->prepare('INSERT INTO accompaniment_requests (request_code, requester_id, notes) VALUES (?, ?, ?)');
            $stmt->execute([$code, $requesterId, $notes !== '' ? $notes : null]);
            $requestId = (int) $pdo->lastInsertId();
            $insert = $pdo->prepare('INSERT INTO accompaniment_movements (request_id,direction,origin_label,destination_label,origin_latitude,origin_longitude,destination_latitude,destination_longitude,departure_at,people_count,desired_companion_gender,expires_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($normalized as $m) $insert->execute([$requestId,$m['direction'],$m['origin'],$m['destination'],$m['origin_lat'],$m['origin_lng'],$m['destination_lat'],$m['destination_lng'],$m['departure'],$m['people'],$m['desired_gender'],$m['expires']]);
            return $requestId;
        });
    }

    private function currentDateTime(DateTimeZone $timezone): DateTimeImmutable
    {
        $testNow = getenv('APP_TEST_NOW');
        if ((app_env('APP_ENV', 'production') ?? 'production') === 'testing' && is_string($testNow) && trim($testNow) !== '') {
            $fixed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', trim($testNow), $timezone);
            if ($fixed instanceof DateTimeImmutable) {
                return $fixed;
            }
        }

        return new DateTimeImmutable('now', $timezone);
    }

    public function expressInterest(int $helperId, int $movementId, int $vehicleId, string $message = ''): int
    {
        if (!$this->helperContractAcceptance($helperId)) {
            throw new DomainException('برای فعال شدن نقش همراه‌یار، ابتدا توافق‌نامه همکاری را امضا کن.');
        }
        return Database::transaction(function (PDO $pdo) use ($helperId,$movementId,$vehicleId,$message): int {
            $stmt=$pdo->prepare("SELECT m.*, r.requester_id FROM accompaniment_movements m JOIN accompaniment_requests r ON r.id=m.request_id WHERE m.id=? FOR UPDATE");
            $stmt->execute([$movementId]); $m=$stmt->fetch();
            if (!$m || $m['status']!=='open' || strtotime($m['expires_at'] ?? '1970-01-01') <= time() || strtotime((string)$m['departure_at']) <= time()) throw new DomainException('این حرکت دیگر پذیرای اعلام آمادگی نیست.');
            if ((int)$m['requester_id']===$helperId) throw new DomainException('برای درخواست خودت نمی‌توانی اعلام آمادگی کنی.');
            $this->assertGenderCompatibility($pdo, $helperId, $m);
            $vehicle=$pdo->prepare("SELECT v.* FROM user_vehicles v JOIN driver_verifications d ON d.vehicle_id=v.id AND d.user_id=v.user_id WHERE v.id=? AND v.user_id=? AND v.is_active=1 AND d.status='approved' LIMIT 1");
            $vehicle->execute([$vehicleId,$helperId]); $v=$vehicle->fetch();
            if (!$v) throw new DomainException('خودروی تأییدشده و فعال برای همراه‌یار پیدا نشد.');
            if ((int)$v['seat_capacity'] < (int)$m['people_count']) throw new DomainException('ظرفیت خودرو برای تعداد همراه‌جویان کافی نیست.');
            $role=$pdo->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_key='helper'");
            $role->execute([$helperId]); if(!$role->fetchColumn()) throw new DomainException('حساب شما نقش همراه‌یار ندارد.');
            $avatar=$pdo->prepare('SELECT avatar_path FROM users WHERE id=?'); $avatar->execute([$helperId]);
            if(trim((string)$avatar->fetchColumn())==='') throw new DomainException('برای فعالیت به‌عنوان همراه‌یار، ابتدا عکس پروفایل خودت را ثبت کن.');
            $existing=$pdo->prepare("SELECT id,status FROM movement_interests WHERE movement_id=? AND helper_id=? FOR UPDATE");
            $existing->execute([$movementId,$helperId]); $row=$existing->fetch();
            if($row && in_array($row['status'],['pending','accepted'],true)) throw new DomainException('قبلاً برای این حرکت اعلام آمادگی کرده‌ای.');
            if($row){$upd=$pdo->prepare("UPDATE movement_interests SET vehicle_id=?,status='pending',message=?,reservation_expires_at=NULL,updated_at=NOW() WHERE id=?");$upd->execute([$vehicleId,substr($message,0,500),$row['id']]);return (int)$row['id'];}
            $ins=$pdo->prepare("INSERT INTO movement_interests (movement_id,helper_id,vehicle_id,message) VALUES (?,?,?,?)");
            $ins->execute([$movementId,$helperId,$vehicleId,substr($message,0,500)]); return (int)$pdo->lastInsertId();
        });
    }


    /** A helper's acceptance immediately creates the agreement; no requester confirmation is needed. */
    public function acceptRequest(int $helperId, int $movementId, int $vehicleId): int
    {
        $legal = $this->helperContractAcceptance($helperId);
        if (!$legal) throw new DomainException('هنوز متن توافق‌نامه همکاری همراه‌یار را امضا نکرده‌ای. ابتدا آن را مطالعه و تأیید کن.');
        return Database::transaction(function(PDO $pdo) use($helperId,$movementId,$vehicleId): int {
            $q=$pdo->prepare("SELECT m.*,r.requester_id FROM accompaniment_movements m JOIN accompaniment_requests r ON r.id=m.request_id WHERE m.id=? FOR UPDATE");
            $q->execute([$movementId]); $m=$q->fetch();
            if(!$m || $m['status']!=='open' || strtotime((string)$m['expires_at'])<=time() || strtotime((string)$m['departure_at'])<=time()) throw new DomainException('این درخواست دیگر باز نیست.');
            if((int)$m['requester_id']===$helperId) throw new DomainException('نمی‌توانی درخواست خودت را بپذیری.');
            $this->assertGenderCompatibility($pdo, $helperId, $m);
            $role=$pdo->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_key='helper'");
            $role->execute([$helperId]); if(!$role->fetchColumn()) throw new DomainException('حساب شما نقش همراه‌یار ندارد.');
            $avatar=$pdo->prepare('SELECT avatar_path FROM users WHERE id=?'); $avatar->execute([$helperId]);
            if(trim((string)$avatar->fetchColumn())==='') throw new DomainException('برای فعالیت به‌عنوان همراه‌یار، ابتدا عکس پروفایل خودت را ثبت کن.');
            $vehicle=$pdo->prepare("SELECT v.* FROM user_vehicles v JOIN driver_verifications d ON d.vehicle_id=v.id AND d.user_id=v.user_id WHERE v.id=? AND v.user_id=? AND v.is_active=1 AND d.status='approved' LIMIT 1");
            $vehicle->execute([$vehicleId,$helperId]); $v=$vehicle->fetch();
            if(!$v) throw new DomainException('خودروی تأییدشده و فعال پیدا نشد.');
            if((int)$v['seat_capacity']<(int)$m['people_count']) throw new DomainException('ظرفیت خودرو برای تعداد همراه‌جویان کافی نیست.');
            $existing=$pdo->prepare("SELECT id FROM movement_interests WHERE movement_id=? AND helper_id=? FOR UPDATE");
            $existing->execute([$movementId,$helperId]); $interestId=$existing->fetchColumn();
            if($interestId){
                $pdo->prepare("UPDATE movement_interests SET vehicle_id=?,status='accepted',updated_at=NOW() WHERE id=?")->execute([$vehicleId,$interestId]);
                $interestId=(int)$interestId;
            } else {
                $ins=$pdo->prepare("INSERT INTO movement_interests (movement_id,helper_id,vehicle_id,status) VALUES (?,?,?,'accepted')");
                $ins->execute([$movementId,$helperId,$vehicleId]); $interestId=(int)$pdo->lastInsertId();
            }
            $pdo->prepare("UPDATE movement_interests SET status='declined',updated_at=NOW() WHERE movement_id=? AND id<>? AND status IN ('pending','accepted')")->execute([$movementId,$interestId]);
            $pdo->prepare("UPDATE accompaniment_movements SET status='agreed',updated_at=NOW() WHERE id=?")->execute([$movementId]);
            $agreement=$pdo->prepare("INSERT INTO accompaniment_agreements (movement_id,interest_id,requester_id,helper_id,status,agreed_at) VALUES (?,?,?,?, 'agreed',NOW())");
            $agreement->execute([$movementId,$interestId,(int)$m['requester_id'],$helperId]); $agreementId=(int)$pdo->lastInsertId();
            $notify=$pdo->prepare("INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())");
            $notify->execute([(int)$m['requester_id'],'accompaniment_agreed','همراه‌یار درخواست را پذیرفت','همراه‌یار درخواستت را پذیرفت. برای هماهنگی وارد گفت‌وگوی درخواست شو.','agreement',$agreementId]);
            return $agreementId;
        });
    }

    /** Legacy requester confirmation retained for older pending interests. */
    public function confirmInterest(int $requesterId, int $interestId): int
    {
        return Database::transaction(function(PDO $pdo) use($requesterId,$interestId): int {
            $q=$pdo->prepare("SELECT i.*,m.people_count,m.desired_companion_gender,m.status movement_status,m.id movement_id,m.request_id,r.requester_id,v.seat_capacity FROM movement_interests i JOIN accompaniment_movements m ON m.id=i.movement_id JOIN accompaniment_requests r ON r.id=m.request_id JOIN user_vehicles v ON v.id=i.vehicle_id WHERE i.id=? FOR UPDATE");
            $q->execute([$interestId]); $row=$q->fetch();
            if(!$row || (int)$row['requester_id']!==$requesterId) throw new DomainException('اعلام آمادگی پیدا نشد.');
            if (!$this->helperContractAcceptance((int)$row['helper_id'])) {
                throw new DomainException('این همراه‌یار هنوز توافق‌نامه فعال را امضا نکرده است؛ امکان تأیید اعلام آمادگی وجود ندارد.');
            }
            $this->assertGenderCompatibility($pdo, (int)$row['helper_id'], $row);
            $avatar=$pdo->prepare('SELECT avatar_path FROM users WHERE id=?'); $avatar->execute([(int)$row['helper_id']]);
            if(trim((string)$avatar->fetchColumn())==='') throw new DomainException('همراه‌یار باید پیش از تأیید، عکس پروفایل خود را ثبت کند.');
            if($row['movement_status']!=='open' || $row['status']!=='pending') throw new DomainException('این اعلام آمادگی دیگر قابل پذیرش نیست.');
            if((int)$row['seat_capacity'] < (int)$row['people_count']) throw new DomainException('ظرفیت خودرو کافی نیست.');
            $dup=$pdo->prepare("SELECT id FROM accompaniment_agreements WHERE movement_id=? AND status IN ('agreed','in_progress') FOR UPDATE");
            $dup->execute([$row['movement_id']]);
            if($dup->fetchColumn()!==false) throw new DomainException('برای این حرکت قبلاً توافق فعال ثبت شده است.');
            $pdo->prepare("UPDATE movement_interests SET status='accepted',updated_at=NOW() WHERE id=?")->execute([$interestId]);
            $pdo->prepare("UPDATE accompaniment_movements SET status='agreed',updated_at=NOW() WHERE id=?")->execute([$row['movement_id']]);
            $pdo->prepare("UPDATE movement_interests SET status='declined',updated_at=NOW() WHERE movement_id=? AND id<>? AND status='pending'")->execute([$row['movement_id'],$interestId]);
            $ins=$pdo->prepare("INSERT INTO accompaniment_agreements (movement_id,interest_id,requester_id,helper_id,status,agreed_at) VALUES (?,?,?,?, 'agreed', NOW())");
            $ins->execute([$row['movement_id'],$interestId,$requesterId,$row['helper_id']]);
            return (int)$pdo->lastInsertId();
        });
    }

    /** Enforce both the passenger's request preference and the helper's profile preference. */
    private function assertGenderCompatibility(PDO $pdo, int $helperId, array $movement): void
    {
        $profiles = $pdo->prepare('SELECT id, gender, helper_companion_gender_preference FROM users WHERE id IN (?, ?) ORDER BY id');
        $profiles->execute([$helperId, (int) $movement['requester_id']]);
        $rows = [];
        foreach ($profiles->fetchAll(PDO::FETCH_ASSOC) as $profile) $rows[(int) $profile['id']] = $profile;
        $helper = $rows[$helperId] ?? null;
        $requester = $rows[(int) $movement['requester_id']] ?? null;
        if (!$helper || !$requester) throw new DomainException('اطلاعات جنسیت کاربران کامل نیست؛ لطفاً پروفایل را تکمیل کن.');
        $requested = (string) ($movement['desired_companion_gender'] ?? 'any');
        $helperPreference = (string) ($helper['helper_companion_gender_preference'] ?? 'any');
        if ($requested !== 'any' && ($helper['gender'] ?? '') !== $requested) {
            throw new DomainException('جنسیت همراه‌یار با ترجیح همراه‌جو سازگار نیست.');
        }
        if ($helperPreference !== 'any' && ($requester['gender'] ?? '') !== $helperPreference) {
            throw new DomainException('همراه‌یار فقط همراه‌جوی با جنسیت انتخاب‌شده را می‌پذیرد.');
        }
        if (($requested !== 'any' && empty($helper['gender'])) || ($helperPreference !== 'any' && empty($requester['gender']))) {
            throw new DomainException('برای بررسی سازگاری جنسیت، اطلاعات پروفایل هر دو طرف باید کامل باشد.');
        }
    }

    /** Cancel every still-active movement in a request by its owner. */
    public function cancelRequest(int $requesterId, int $requestId): void
    {
        Database::transaction(function (PDO $pdo) use ($requesterId, $requestId): void {
            $request = $pdo->prepare('SELECT id FROM accompaniment_requests WHERE id=? AND requester_id=? FOR UPDATE');
            $request->execute([$requestId, $requesterId]);
            if (!$request->fetchColumn()) throw new DomainException('درخواست موردنظر پیدا نشد.');
            $movements = $pdo->prepare('SELECT id,status FROM accompaniment_movements WHERE request_id=? FOR UPDATE');
            $movements->execute([$requestId]);
            $cancelledAny = false;
            $notify = $pdo->prepare('INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())');
            foreach ($movements->fetchAll() as $movement) {
                $movementId = (int) $movement['id'];
                if (!in_array($movement['status'], ['open','awaiting_confirmation','agreed','in_progress'], true)) continue;
                $cancelledAny = true;
                $helpers = $pdo->prepare("SELECT DISTINCT helper_id FROM movement_interests WHERE movement_id=? AND status IN ('pending','accepted')");
                $helpers->execute([$movementId]);
                $helperIds = array_map('intval', $helpers->fetchAll(PDO::FETCH_COLUMN));
                $agreements = $pdo->prepare("SELECT id,helper_id FROM accompaniment_agreements WHERE movement_id=? AND status IN ('agreed','in_progress') FOR UPDATE");
                $agreements->execute([$movementId]);
                foreach ($agreements->fetchAll() as $agreement) {
                    $helperIds[] = (int) $agreement['helper_id'];
                    $pdo->prepare("UPDATE accompaniment_agreements SET status='cancelled',cancelled_at=NOW(),updated_at=NOW() WHERE id=?")->execute([(int) $agreement['id']]);
                }
                $pdo->prepare("UPDATE movement_interests SET status='withdrawn',updated_at=NOW() WHERE movement_id=? AND status IN ('pending','accepted')")->execute([$movementId]);
                $pdo->prepare("UPDATE accompaniment_movements SET status='cancelled',cancelled_by_role='seeker',cancellation_reason='لغو توسط همراه‌جو',updated_at=NOW() WHERE id=?")->execute([$movementId]);
                foreach (array_unique($helperIds) as $helperId) {
                    $notify->execute([$helperId,'request_cancelled','درخواست همراهی لغو شد','همراه‌جو درخواست همراهی را لغو کرده است.','movement',$movementId]);
                }
            }
            if (!$cancelledAny) throw new DomainException('این درخواست حرکت فعالی برای لغو ندارد.');
            $this->closeRequestIfFinished($pdo, $requestId);
        });
    }

    /** Cancel an accepted agreement by its helper and notify the requester. */
    public function cancelAgreement(int $helperId, int $agreementId): void
    {
        Database::transaction(function (PDO $pdo) use ($helperId, $agreementId): void {
            $q = $pdo->prepare('SELECT * FROM accompaniment_agreements WHERE id=? FOR UPDATE');
            $q->execute([$agreementId]);
            $agreement = $q->fetch();
            if (!$agreement || (int) $agreement['helper_id'] !== $helperId) throw new DomainException('توافق موردنظر پیدا نشد.');
            if (!in_array($agreement['status'], ['agreed','in_progress'], true)) throw new DomainException('این توافق دیگر قابل لغو نیست.');
            $pdo->prepare("UPDATE accompaniment_agreements SET status='cancelled',cancelled_at=NOW(),updated_at=NOW() WHERE id=?")->execute([$agreementId]);
            $pdo->prepare("UPDATE accompaniment_movements SET status='cancelled',cancelled_by_role='helper',cancellation_reason='لغو توافق توسط همراه‌یار',updated_at=NOW() WHERE id=?")->execute([(int) $agreement['movement_id']]);
            $requestIdQuery=$pdo->prepare('SELECT request_id FROM accompaniment_movements WHERE id=?'); $requestIdQuery->execute([(int)$agreement['movement_id']]);
            $this->closeRequestIfFinished($pdo, (int)$requestIdQuery->fetchColumn());
            $pdo->prepare("UPDATE movement_interests SET status='withdrawn',updated_at=NOW() WHERE id=? AND status='accepted'")->execute([(int) $agreement['interest_id']]);
            $notify = $pdo->prepare('INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())');
            $notify->execute([(int) $agreement['requester_id'],'agreement_cancelled','همراه‌یار توافق را لغو کرد','همراه‌یار از ادامه این همراهی منصرف شده و توافق را لغو کرده است.','agreement',$agreementId]);
        });
    }

    /**
     * Expire unanswered requests at midnight and cancel accepted agreements
     * when the helper has not confirmed pickup within 30 minutes of departure.
     * Safe to run repeatedly from cron or normal page requests.
     */
    public function expireOverdue(): void
    {
        Database::transaction(function (PDO $pdo): void {
            $notify = $pdo->prepare('INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())');

            $open = $pdo->query("SELECT m.id,m.request_id,r.requester_id FROM accompaniment_movements m JOIN accompaniment_requests r ON r.id=m.request_id WHERE m.status='open' AND m.expires_at IS NOT NULL AND m.expires_at<=NOW() FOR UPDATE");
            foreach ($open->fetchAll(PDO::FETCH_ASSOC) as $movement) {
                $movementId = (int) $movement['id'];
                $pdo->prepare("UPDATE accompaniment_movements SET status='expired',cancelled_by_role='system',cancellation_reason='پایان مهلت پذیرش در ساعت ۲۴',updated_at=NOW() WHERE id=? AND status='open'")->execute([$movementId]);
                $pdo->prepare("UPDATE movement_interests SET status='expired',updated_at=NOW() WHERE movement_id=? AND status IN ('pending','accepted')")->execute([$movementId]);
                $notify->execute([(int)$movement['requester_id'],'request_expired','مهلت درخواست به پایان رسید','درخواست همراهی تا ساعت ۲۴ توسط همراه‌یار پذیرفته نشد و به‌صورت خودکار لغو شد.','movement',$movementId]);
                $this->closeRequestIfFinished($pdo, (int) $movement['request_id']);
            }

            $missed = $pdo->query("SELECT a.id agreement_id,a.helper_id,a.requester_id,a.movement_id,m.request_id FROM accompaniment_agreements a JOIN accompaniment_movements m ON m.id=a.movement_id WHERE a.status='agreed' AND a.started_at IS NULL AND m.departure_at<=DATE_SUB(NOW(),INTERVAL 30 MINUTE) FOR UPDATE");
            foreach ($missed->fetchAll(PDO::FETCH_ASSOC) as $agreement) {
                $agreementId = (int) $agreement['agreement_id'];
                $helperId = (int) $agreement['helper_id'];
                $requesterId = (int) $agreement['requester_id'];
                $movementId = (int) $agreement['movement_id'];
                $pdo->prepare("UPDATE accompaniment_agreements SET status='cancelled',cancelled_at=NOW(),updated_at=NOW() WHERE id=? AND status='agreed'")->execute([$agreementId]);
                $pdo->prepare("UPDATE accompaniment_movements SET status='cancelled',cancelled_by_role='system',cancellation_reason='عدم تأیید سوارشدن توسط همراه‌یار تا ۳۰ دقیقه پس از زمان حرکت',updated_at=NOW() WHERE id=? AND status='agreed'")->execute([$movementId]);
                $pdo->prepare("UPDATE movement_interests SET status='expired',updated_at=NOW() WHERE id=(SELECT interest_id FROM accompaniment_agreements WHERE id=?) AND status='accepted'")->execute([$agreementId]);
                $pdo->prepare('INSERT IGNORE INTO helper_no_show_strikes(agreement_id,helper_id,created_at) VALUES(?,?,NOW())')->execute([$agreementId,$helperId]);
                $strikeQuery = $pdo->prepare('SELECT COUNT(*) FROM helper_no_show_strikes WHERE helper_id=?');
                $strikeQuery->execute([$helperId]);
                $strikeCount = (int) $strikeQuery->fetchColumn();
                if ($strikeCount >= 2) {
                    $pdo->prepare("UPDATE users SET account_status='suspended',updated_at=NOW() WHERE id=? AND account_status='approved'")->execute([$helperId]);
                    $helperTitle = 'حساب همراه‌یار تعلیق شد';
                    $helperBody = 'به دلیل تکرار عدم سوار کردن همراه‌جو، حساب کاربری شما تعلیق شد.';
                } else {
                    $helperTitle = 'امتیاز منفی برای عدم سوار کردن همراه‌جو';
                    $helperBody = 'به دلیل عدم سوار کردن مسافر در زمان توافق‌شده، یک امتیاز منفی دریافت کرده‌اید. در صورت تکرار، حساب کاربری شما تعلیق می‌گردد.';
                }
                $notify->execute([$helperId,'helper_no_show_penalty',$helperTitle,$helperBody,'agreement',$agreementId]);
                $notify->execute([$requesterId,'helper_no_show_cancelled','همراهی لغو شد','همراه‌یار تا ۳۰ دقیقه پس از ساعت اعلام‌شده، سوار شدن شما را تأیید نکرد؛ توافق به‌صورت خودکار لغو شد.','agreement',$agreementId]);
                $this->closeRequestIfFinished($pdo, (int) $agreement['request_id']);
            }
        });
    }

    public function start(int $helperId,int $agreementId): void
    {
        $this->expireOverdue();
        $this->transition($helperId,$agreementId,'agreed','in_progress','started_at');
    }
    public function complete(int $helperId,int $agreementId): void
    {
        $this->transition($helperId,$agreementId,'in_progress','completed','completed_at');
    }
    private function transition(int $helperId,int $agreementId,string $from,string $to,string $column): void
    {
        Database::transaction(function(PDO $pdo)use($helperId,$agreementId,$from,$to,$column):void{
            $q=$pdo->prepare('SELECT * FROM accompaniment_agreements WHERE id=? FOR UPDATE');$q->execute([$agreementId]);$a=$q->fetch();
            if(!$a || (int)$a['helper_id']!==$helperId) throw new DomainException('توافق موردنظر پیدا نشد.');
            if($a['status']!==$from) throw new DomainException('وضعیت این همراهی اجازه این عملیات را نمی‌دهد.');
            $pdo->prepare("UPDATE accompaniment_agreements SET status=?, {$column}=NOW(),updated_at=NOW() WHERE id=?")->execute([$to,$agreementId]);
            $movementStatus=$to==='completed'?'completed':'in_progress';
            $pdo->prepare('UPDATE accompaniment_movements SET status=?,updated_at=NOW() WHERE id=?')->execute([$movementStatus,$a['movement_id']]);
            if ($to === 'completed') {
                $requestIdQuery=$pdo->prepare('SELECT request_id FROM accompaniment_movements WHERE id=?');
                $requestIdQuery->execute([(int)$a['movement_id']]);
                $this->closeRequestIfFinished($pdo, (int)$requestIdQuery->fetchColumn());
            }
            $notify=$pdo->prepare('INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())');
            $notify->execute([(int)$a['requester_id'],$to==='in_progress'?'accompaniment_started':'accompaniment_completed',$to==='in_progress'?'همراهی آغاز شد':'همراهی به پایان رسید',$to==='in_progress'?'همراه‌یار تأیید کرد که تو را سوار کرده است.':'همراه‌یار پایان همراهی و پیاده شدن را تأیید کرد.','agreement',$agreementId]);
        });
    }

    public function recordVoluntaryAmount(int $requesterId,int $agreementId,string $amount): void
    {
        if(!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/',$amount)) throw new InvalidArgumentException('مبلغ واردشده معتبر نیست.');
        Database::transaction(function(PDO $pdo)use($requesterId,$agreementId,$amount):void{
            $q=$pdo->prepare('SELECT * FROM accompaniment_agreements WHERE id=? FOR UPDATE');$q->execute([$agreementId]);$a=$q->fetch();
            if(!$a || (int)$a['requester_id']!==$requesterId || $a['status']!=='completed') throw new DomainException('ثبت مبلغ فقط پس از پایان همراهی و توسط همراه‌جو مجاز است.');
            $pdo->prepare('UPDATE accompaniment_agreements SET received_amount=?,amount_currency=\'IRT\',updated_at=NOW() WHERE id=?')->execute([$amount,$agreementId]);
        });
    }

    public function review(int $reviewerId,int $agreementId,int $rating,string $comment='',array $attributes=[],string $paymentChoice='',string $amount='',array $passengerAttributes=[]): void
    {
        if($rating<1 || $rating>5 || strlen($comment)>1000) throw new InvalidArgumentException('امتیاز یا توضیح معتبر نیست.');
        if (!in_array($paymentChoice, ['paid','not_paid'], true) && $paymentChoice !== '') throw new InvalidArgumentException('وضعیت پرداخت را انتخاب کن.');
        $driverColumns = ['good_manner','clean_vehicle','punctual','trustworthy','kind_companion','comfortable_temperature'];
        $passengerColumns = ['passenger_punctual','passenger_respectful','passenger_responsive','passenger_accurate_request','passenger_grateful'];
        $driverValues = array_fill_keys($driverColumns, 0);
        $passengerValues = array_fill_keys($passengerColumns, 0);
        Database::transaction(function(PDO $pdo)use($reviewerId,$agreementId,$rating,$comment,$attributes,$passengerAttributes,$driverColumns,$passengerColumns,&$driverValues,&$passengerValues,$paymentChoice,$amount):void{
            $q=$pdo->prepare('SELECT * FROM accompaniment_agreements WHERE id=? FOR UPDATE');$q->execute([$agreementId]);$a=$q->fetch();
            if(!$a || $a['status']!=='completed' || !in_array($reviewerId,[(int)$a['requester_id'],(int)$a['helper_id']],true)) throw new DomainException('ثبت امتیاز فقط برای طرفین و پس از پایان همراهی ممکن است.');
            $isPassenger = $reviewerId === (int)$a['requester_id'];
            if (!$isPassenger && !$this->helperContractAcceptance($reviewerId)) {
                throw new DomainException('برای ثبت امتیاز به‌عنوان همراه‌یار، ابتدا توافق‌نامه جدید را امضا کن.');
            }
            $reviewee = $isPassenger ? (int)$a['helper_id'] : (int)$a['requester_id'];
            if ($isPassenger) {
                foreach ($driverColumns as $column) $driverValues[$column] = !empty($attributes[$column]) ? 1 : 0;
                if (!in_array($paymentChoice, ['paid','not_paid'], true)) throw new DomainException('یکی از گزینه‌های وضعیت پرداخت را انتخاب کن.');
                if ($paymentChoice === 'paid') {
                    if (!preg_match('/^[0-9۰-۹٠-٩]{1,10}$/u', $amount)) throw new DomainException('مبلغ پرداخت‌شده را به تومان وارد کن.');
                    $amount = strtr($amount, ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
                    if ((int)$amount < 1) throw new DomainException('برای گزینه «پرداخت کردم»، مبلغ باید بیشتر از صفر باشد.');
                    $pdo->prepare("UPDATE accompaniment_agreements SET received_amount=?,amount_currency='IRT',requester_payment_status='paid',payment_confirmation_status='pending',payment_confirmed_at=NULL,payment_reported_at=NULL,updated_at=NOW() WHERE id=?")->execute([(int)$amount,$agreementId]);
                    $notify=$pdo->prepare('INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())');
                    $notify->execute([(int)$a['helper_id'],'voluntary_payment_reported','اعلام مبلغ داوطلبانه','همراه‌جو اعلام کرده مبلغ '.number_format((int)$amount).' تومان داوطلبانه پرداخت کرده است. لطفاً دریافت آن را تأیید یا گزارش کن.','agreement',$agreementId]);
                } else {
                    $driverValues['kind_companion'] = 1;
                    $pdo->prepare("UPDATE accompaniment_agreements SET received_amount=0,amount_currency='IRT',requester_payment_status='not_paid',payment_confirmation_status=NULL,payment_confirmed_at=NULL,payment_reported_at=NULL,updated_at=NOW() WHERE id=?")->execute([$agreementId]);
                }
            } else {
                foreach ($passengerColumns as $column) $passengerValues[$column] = !empty($passengerAttributes[$column]) ? 1 : 0;
            }
            $columns = array_merge($driverColumns, $passengerColumns);
            $columnSql = implode(',', $columns);
            $placeholders = implode(',', array_fill(0, 5 + count($columns), '?'));
            $ins=$pdo->prepare("INSERT IGNORE INTO accompaniment_reviews (agreement_id,reviewer_id,reviewee_id,rating,comment,{$columnSql}) VALUES ({$placeholders})");
            $ins->execute([$agreementId,$reviewerId,$reviewee,$rating,$comment!==''?$comment:null,...array_values($driverValues),...array_values($passengerValues)]);
            if ($ins->rowCount() !== 1) throw new DomainException('برای این همراهی قبلاً امتیاز ثبت کرده‌ای.');
        });
    }

    public function respondToPayment(int $helperId,int $agreementId,bool $received): void
    {
        Database::transaction(function(PDO $pdo) use($helperId,$agreementId,$received):void {
            $q=$pdo->prepare('SELECT * FROM accompaniment_agreements WHERE id=? FOR UPDATE');$q->execute([$agreementId]);$a=$q->fetch();
            if(!$a || (int)$a['helper_id']!==$helperId || $a['status']!=='completed' || $a['requester_payment_status']!=='paid' || $a['payment_confirmation_status']!=='pending') {
                throw new DomainException('اعلام مبلغی برای تأیید در این همراهی وجود ندارد.');
            }
            $status=$received?'confirmed':'disputed';
            $column=$received?'payment_confirmed_at':'payment_reported_at';
            $pdo->prepare("UPDATE accompaniment_agreements SET payment_confirmation_status=?,{$column}=NOW(),updated_at=NOW() WHERE id=?")->execute([$status,$agreementId]);
            $notify=$pdo->prepare('INSERT INTO notifications(user_id,notification_key,title,body,related_type,related_id,created_at) VALUES(?,?,?,?,?,?,NOW())');
            $notify->execute([(int)$a['requester_id'],$received?'payment_received_confirmed':'payment_received_disputed',$received?'دریافت مبلغ تأیید شد':'گزارش مغایرت مبلغ','همراه‌یار '.($received?'دریافت مبلغ اعلام‌شده را تأیید کرد.':'اعلام کرده مبلغ ثبت‌شده را دریافت نکرده است؛ لطفاً موضوع را پیگیری کن.'),'agreement',$agreementId]);
        });
    }

    public function contactDetails(int $userId,int $agreementId): array
    {
        $q=Database::connection()->prepare("SELECT a.helper_id,u.id,u.first_name,u.last_name,u.mobile,v.manufacturer,v.model,v.color,v.plate_part_1,v.plate_part_2,v.plate_part_3,v.plate_region FROM accompaniment_agreements a JOIN users u ON u.id=IF(a.requester_id=?,a.helper_id,a.requester_id) LEFT JOIN movement_interests i ON i.id=a.interest_id LEFT JOIN user_vehicles v ON v.id=i.vehicle_id WHERE a.id=? AND (a.requester_id=? OR a.helper_id=?) AND a.status IN ('agreed','in_progress','completed') LIMIT 1");
        $q->execute([$userId,$agreementId,$userId,$userId]);$row=$q->fetch();
        if(!$row) throw new DomainException('اطلاعات تماس فقط برای طرفین توافق قابل مشاهده است.');
        if ((int)$row['helper_id'] === $userId && !$this->helperContractAcceptance($userId)) {
            throw new DomainException('برای دسترسی همراه‌یار، ابتدا توافق‌نامه جدید را امضا کن.');
        }
        return $row;
    }


    /** Return true only after the helper has accepted the active helper contract. */
    private function helperContractAcceptance(int $helperId): bool
    {
        $pdo = Database::connection();
        $q = $pdo->prepare("SELECT a.id FROM user_legal_acceptances a JOIN legal_documents d ON d.id=a.legal_document_id WHERE d.document_key='helper_contract' AND d.is_active=1 AND a.user_id=? LIMIT 1");
        $q->execute([$helperId]);
        return (bool) $q->fetchColumn();
    }

    private function closeRequestIfFinished(PDO $pdo, int $requestId): void
    {
        if ($requestId <= 0) return;
        $stmt = $pdo->prepare(
            "UPDATE accompaniment_requests r
             SET closed_at = COALESCE(closed_at, NOW()), updated_at = NOW()
             WHERE r.id = ?
               AND EXISTS (SELECT 1 FROM accompaniment_movements m WHERE m.request_id = r.id)
               AND NOT EXISTS (
                   SELECT 1 FROM accompaniment_movements m
                   WHERE m.request_id = r.id
                     AND m.status IN ('open','awaiting_confirmation','agreed','in_progress')
               )"
        );
        $stmt->execute([$requestId]);
    }

    public function expireUnanswered(): int
    {
        return Database::transaction(function(PDO $pdo):int{
            $stmt=$pdo->prepare("UPDATE accompaniment_movements SET status='expired',cancelled_by_role='system',cancellation_reason='پایان مهلت پذیرش در ساعت ۲۴',updated_at=NOW() WHERE status='open' AND expires_at IS NOT NULL AND expires_at<=NOW()");
            $stmt->execute();
            $pdo->exec("UPDATE accompaniment_requests r
                SET closed_at=COALESCE(closed_at,NOW()),updated_at=NOW()
                WHERE r.closed_at IS NULL
                  AND EXISTS (SELECT 1 FROM accompaniment_movements m WHERE m.request_id=r.id)
                  AND NOT EXISTS (SELECT 1 FROM accompaniment_movements m WHERE m.request_id=r.id AND m.status IN ('open','awaiting_confirmation','agreed','in_progress'))");
            return $stmt->rowCount();
        });
    }

    public function dashboardStats(): array
    {
        $pdo=Database::connection();
        return [
            'users'=>(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'pending'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE account_status='pending'")->fetchColumn(),
            'seekers'=>(int)$pdo->query("SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE r.role_key='seeker'")->fetchColumn(),
            'helpers'=>(int)$pdo->query("SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE r.role_key='helper'")->fetchColumn(),
            'open_movements'=>(int)$pdo->query("SELECT COUNT(*) FROM accompaniment_movements WHERE status='open'")->fetchColumn(),
            'agreements'=>(int)$pdo->query("SELECT COUNT(*) FROM accompaniment_agreements WHERE status IN ('agreed','in_progress')")->fetchColumn(),
        ];
    }
}
