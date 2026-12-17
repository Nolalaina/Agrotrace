import json

from django.http import JsonResponse
from django.views.decorators.csrf import csrf_exempt
from django.views.decorators.http import require_http_methods

from .models import Exploitation, Lot


@require_http_methods(["GET"])
def health(request):
    return JsonResponse({"status": "ok", "service": "agrotrace-django-api"})


@csrf_exempt
@require_http_methods(["GET", "POST"])
def exploitations(request):
    if request.method == "GET":
        data = [
            {"id": item.id, "nom": item.nom, "adresse": item.adresse}
            for item in Exploitation.objects.all().order_by("nom")
        ]
        return JsonResponse({"results": data})

    try:
        payload = json.loads(request.body or "{}")
    except json.JSONDecodeError:
        return JsonResponse({"error": "JSON invalide"}, status=400)

    nom = str(payload.get("nom", "")).strip()
    if not nom:
        return JsonResponse({"error": "Le nom de l'exploitation est requis"}, status=400)

    item = Exploitation.objects.create(nom=nom, adresse=str(payload.get("adresse", "")).strip())
    return JsonResponse({"id": item.id, "nom": item.nom, "adresse": item.adresse}, status=201)


@require_http_methods(["GET"])
def lots(request):
    queryset = Lot.objects.select_related("exploitation").order_by("-created_at")

    statut = request.GET.get("statut")
    if statut:
        queryset = queryset.filter(statut=statut)

    data = [
        {
            "id": item.id,
            "code": item.code,
            "poids_total_kg": str(item.poids_total_kg),
            "qualite": item.qualite,
            "statut": item.statut,
            "exploitation": item.exploitation.nom,
        }
        for item in queryset[:100]
    ]
    return JsonResponse({"results": data})

# Create your views here.
