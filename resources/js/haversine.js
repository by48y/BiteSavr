export function haversineKm(fromLatitude, fromLongitude, toLatitude, toLongitude) {
    const radians = Math.PI / 180;
    const latitudeDelta = (toLatitude - fromLatitude) * radians;
    const longitudeDelta = (toLongitude - fromLongitude) * radians;
    const calculation = Math.sin(latitudeDelta / 2) ** 2
        + Math.cos(fromLatitude * radians) * Math.cos(toLatitude * radians)
        * Math.sin(longitudeDelta / 2) ** 2;

    return 2 * 6371 * Math.asin(Math.sqrt(Math.min(1, calculation)));
}
