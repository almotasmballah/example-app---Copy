import json
from locust import HttpUser, task, between

class NonSecureTestUser(HttpUser):
    # وقت انتظار شبه معدوم لمحاكاة نقرات سريعة جداً ومتزامنة في نفس الأجزاء من الملي ثانية
    wait_time = between(0.001, 0.01)

    @task
    def checkout_without_lock(self):
        headers = {'Content-Type': 'application/json', 'Accept': 'application/json'}
        payload = {"product_id": 1} # تأكد أن المنتج 1 موجود بالمخزن وقيمته مثلاً 10

        # ضرب الدالة غير الآمنة
        self.client.post("/api/unsecure-checkout", data=json.dumps(payload), headers=headers)