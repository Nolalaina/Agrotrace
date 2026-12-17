from django.test import TestCase


class AgrotraceApiTests(TestCase):
    def test_health(self):
        response = self.client.get('/api/health/')

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()['status'], 'ok')

    def test_create_exploitation_requires_name(self):
        response = self.client.post(
            '/api/exploitations/',
            data='{}',
            content_type='application/json',
        )

        self.assertEqual(response.status_code, 400)

    def test_create_exploitation(self):
        response = self.client.post(
            '/api/exploitations/',
            data='{"nom":"Verger Test","adresse":"Antananarivo"}',
            content_type='application/json',
        )

        self.assertEqual(response.status_code, 201)
        self.assertEqual(response.json()['nom'], 'Verger Test')
